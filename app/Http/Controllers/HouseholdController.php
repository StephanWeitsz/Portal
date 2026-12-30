<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Services\HouseholdAccess as Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Spatie\Permission\Models\Role;

class HouseholdController extends Controller
{
    use PasswordValidationRules;

    public function index(Request $request)
    {
        $managers = Access::managers($request->user())->with('property')->get();
        $members = $managers->mapWithKeys(fn ($manager) => [$manager->id => Access::members($manager)->with('occupant')->get()]);
        $pending = HouseholdInvitation::pending()->whereIn('occupancy_id', $members->flatten()->pluck('id'))->pluck('occupancy_id');
        $tenancies = Access::tenancies($request->user())->with('property', 'resident')->paginate(20);
        $endings = DB::table('tenancy_endings')->whereIn('occupancy_id', $tenancies->pluck('id'))->pluck('effective_on', 'occupancy_id');
        $counts = Occupancy::whereIn('tenancy_id', $tenancies->pluck('id'))->whereNull('end_date')
            ->selectRaw('tenancy_id, count(*) as total')->groupBy('tenancy_id')->pluck('total', 'tenancy_id');

        return view('household.index', compact('managers', 'members', 'pending', 'tenancies', 'endings', 'counts'));
    }

    public function change(Request $request, int $manager, ?int $member = null)
    {
        $action = $request->validate(['action' => 'required|in:save,remove,invite,cancel'])['action'];
        DB::transaction(function () use ($request, $manager, $member, $action) {
            $head = Access::managers($request->user())->lockForUpdate()->findOrFail($manager);
            $record = $member ? Access::members($head)->lockForUpdate()->findOrFail($member) : null;
            abort_unless($record || $action === 'save', 404);
            if ($action === 'remove') {
                $request->validate(['confirm' => 'accepted']);
                Access::close($record);

                return;
            }
            if ($action === 'cancel') {
                Access::cancel($record);

                return;
            }
            if ($action === 'save') {
                $data = $request->validate([
                    'name' => 'required|string|max:255', 'relationship' => 'required|string|max:120',
                    'email' => 'nullable|required_if:invite,1|email|max:255', 'phone' => 'nullable|string|max:80',
                    'notes' => 'nullable|string|max:2000', 'start_date' => 'required|date_format:Y-m-d|before_or_equal:today',
                ]);
                $start = $data['start_date'];
                unset($data['start_date']);
                if ($record) {
                    if ($record->resident_id) {
                        unset($data['email']);
                    } elseif (($data['email'] ?? null) !== $record->occupant->email) {
                        Access::cancel($record);
                    }
                    $record->occupant->update($data);
                    $record->update(['start_date' => $start]);
                    if ($record->resident_id) {
                        Household::findOrFail($head->household_id)->users()->updateExistingPivot($record->resident_id, ['relationship' => $data['relationship']]);
                    }
                } else {
                    $person = Occupant::create($data + ['household_id' => $head->household_id]);
                    $tenant = $head->household_role === 'primary_tenant';
                    $record = Occupancy::create(['occupant_id' => $person->id, 'property_id' => $head->property_id,
                        'household_id' => $head->household_id, 'tenancy_id' => $tenant ? $head->id : null,
                        'status' => $tenant ? 'tenant' : 'resident', 'household_role' => $tenant ? 'tenant_member' : 'owner_member',
                        'start_date' => $start]);
                }
            }
            if ($action === 'invite' || $request->boolean('invite')) {
                Access::invite($record, $request->user());
            }
        });

        return back()->with('status', 'Household updated.');
    }

    public function classify(Request $request, int $occupancy)
    {
        $role = $request->validate(['role' => 'required|in:resident_owner,primary_tenant,owner_member,tenant_member', 'verified' => 'accepted'])['role'];
        DB::transaction(function () use ($occupancy, $role) {
            $record = Occupancy::whereNull('end_date')->whereNull('household_role')->lockForUpdate()->findOrFail($occupancy);
            $property = $record->property()->lockForUpdate()->firstOrFail();
            $household = Household::where('property_id', $property->id)->whereKey($record->occupant?->household_id)->first();
            $user = $record->resident ?? $record->occupant?->user;
            if (! $household || ! $record->occupant || ($record->occupant->user_id && $record->occupant->user_id !== $user?->id)
                || $record->occupant->occupancies()->whereNull('end_date')->count() > 1) {
                throw ValidationException::withMessages(['role' => 'Check the household and linked resident account first.']);
            }
            $active = Occupancy::where('property_id', $property->id)->whereNull('end_date')->whereNotNull('household_role');
            $tenant = (clone $active)->where('household_role', 'primary_tenant')->first();
            $owner = (clone $active)->where('household_role', 'resident_owner')->first();
            $valid = match ($role) {
                'resident_owner' => ! $tenant && $user && Access::owners($property->id)->where('owner_id', $user->id)->exists(),
                'primary_tenant' => ! $active->exists(),
                'owner_member' => $owner && $owner->household_id === $household->id,
                'tenant_member' => $tenant && $tenant->household_id === $household->id,
            };
            $manager = in_array($role, ['primary_tenant', 'resident_owner']);
            if (! $valid || ($manager && ! $user?->canAccessPortal())
                || ($user && (clone $active)->where('resident_id', $user->id)->exists())
                || ($household->primary_contact_id && ! $owner && ! $tenant && $household->primary_contact_id !== $user?->id)) {
                throw ValidationException::withMessages(['role' => 'Check verified ownership, the primary contact and existing household managers. Verify the manager before household members.']);
            }
            if ($manager && ! $household->primary_contact_id) {
                $household->update(['primary_contact_id' => $user->id]);
            }
            if ($user) {
                $household->users()->syncWithoutDetaching([$user->id => ['relationship' => $record->occupant->relationship,
                    'is_primary' => $household->primary_contact_id === $user->id]]);
            }
            $record->update(['household_role' => $role, 'household_id' => $household->id, 'resident_id' => $user?->id,
                'status' => $role === 'resident_owner' ? 'owner' : ($role === 'owner_member' ? 'resident' : 'tenant'),
                'tenancy_id' => $role === 'tenant_member' ? $tenant->id : null]);
        });

        return back()->with('status', 'Household role verified.');
    }

    public function end(Request $request, int $tenant)
    {
        $data = $request->validate(['effective_on' => 'required|date_format:Y-m-d|after_or_equal:'.today('Africa/Johannesburg')->toDateString(),
            'reason' => 'required|string|max:2000', 'confirm' => 'accepted', 'affected' => 'required|integer|min:1']);
        DB::transaction(function () use ($request, $tenant, $data) {
            $record = Access::tenancies($request->user())->lockForUpdate()->findOrFail($tenant);
            if (Occupancy::where('property_id', $record->property_id)->whereNull('end_date')->whereNull('household_role')->exists()) {
                throw ValidationException::withMessages(['affected' => 'Ask the managing agent to classify outstanding residents before ending this tenancy.']);
            }
            if (Access::members($record)->count() + 1 !== (int) $data['affected']) {
                throw ValidationException::withMessages(['affected' => 'The household changed. Check the count and confirm again.']);
            }
            Access::schedule($record, $request->user(), $data);
        });
        Access::processDue();

        return back()->with('status', 'Tenancy end recorded.');
    }

    public function accept(Request $request, string $token)
    {
        Access::processDue();
        $invite = HouseholdInvitation::pending()->where('token_hash', hash('sha256', $token))->firstOrFail();
        $account = User::whereRaw('lower(email) = ?', [strtolower($invite->email)])->first();
        if ($account && $account->access_status !== 'ended' && ! $request->user()) {
            return redirect()->guest(route('login'));
        }
        abort_if($request->user() && ! $request->user()->is($account), 403, 'Sign in with the invited email address.');
        if ($request->isMethod('get')) {
            return response()->view('household.accept', compact('invite', 'account'))
                ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        }
        if (! $account) {
            $request->validate(['password' => $this->passwordRules()]);
        } elseif (! $request->user()) {
            $request->validate(['password' => 'required|string']);
            abort_unless(Hash::check($request->password, $account->password), 403);
        }
        DB::transaction(function () use ($invite, $request, $account) {
            $record = Occupancy::whereNull('end_date')->whereIn('household_role', ['owner_member', 'tenant_member'])
                ->whereNull('resident_id')->lockForUpdate()->findOrFail($invite->occupancy_id);
            $invite = HouseholdInvitation::pending()->lockForUpdate()->findOrFail($invite->id);
            $issuer = User::findOrFail($invite->invited_by);
            abort_unless($issuer->canAccessPortal() && Access::managers($issuer)->where('household_id', $record->household_id)
                ->get()->contains(fn ($head) => Access::members($head)->whereKey($record->id)->exists()), 403);
            abort_unless($record->occupant->email === $invite->email, 403);
            $user = $account ? User::lockForUpdate()->findOrFail($account->id) : User::create([
                'name' => $record->occupant->name, 'email' => $invite->email,
                'password' => $request->password, 'access_status' => 'approved',
            ]);
            abort_if(strcasecmp($user->email, $invite->email) || ! in_array($user->access_status, ['approved', 'ended']), 403);
            if ($user->occupancies()->whereNull('end_date')->where('property_id', $record->property_id)->exists()) {
                throw ValidationException::withMessages(['account' => 'You already live at this property. Contact the managing agent.']);
            }
            $user->forceFill(['access_status' => 'approved', 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->assignRole(Role::findOrCreate('resident'));
            $record->update(['resident_id' => $user->id]);
            if (! Occupant::withTrashed()->where('user_id', $user->id)->exists()) {
                $record->occupant->update(['user_id' => $user->id]);
            }
            Household::findOrFail($record->household_id)->users()->syncWithoutDetaching([
                $user->id => ['relationship' => $record->occupant->relationship, 'is_primary' => false],
            ]);
            $invite->update(['accepted_at' => now()]);
        });

        return redirect()->route($request->user() ? 'dashboard' : 'login')->with('status', 'Household invitation accepted.');
    }
}
