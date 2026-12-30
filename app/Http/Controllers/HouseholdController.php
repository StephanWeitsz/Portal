<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Services\HouseholdAccess as Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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

        $previewUrl = null;
        if ($encrypted = $request->session()->pull('householdPreview')) {
            $preview = Crypt::decrypt($encrypted);
            if ($preview['actor'] === $request->user()->id && Access::previewAllowed($request->user(), $preview['email'])
                && HouseholdInvitation::pending()->whereIn('occupancy_id', $pending)
                    ->where('invited_by', $preview['actor'])->where('token_hash', hash('sha256', $preview['token']))->exists()) {
                $previewUrl = route('household.accept', $preview['token']);
            }
        }

        return view('household.index', compact('managers', 'members', 'pending', 'tenancies', 'endings', 'counts', 'previewUrl'));
    }

    public function change(Request $request, int $manager, ?int $member = null)
    {
        $action = $request->validate(['action' => 'required|in:save,remove,invite,cancel'])['action'];
        $preview = DB::transaction(function () use ($request, $manager, $member, $action) {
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
                return Access::invite($record, $request->user());
            }
        });

        if ($preview) {
            return redirect()->route('household.index')->with('householdPreview', Crypt::encrypt($preview));
        }
        if ($action === 'invite' || ($action === 'save' && $request->boolean('invite'))) {
            $message = match (config('mail.mailers.'.config('mail.default').'.transport')) {
                'log' => 'Invitation created. Email is in log-only mode. No email was sent to the resident.',
                'array' => 'Invitation created in test mode. No email was sent.',
                default => 'Invitation submitted to the mail service. Delivery is not confirmed.',
            };

            return back()->with('status', $message);
        }

        return back()->with('status', 'Household updated.');
    }

    public function classify(Request $request, int $occupancy)
    {
        $redirect = redirect()->route('admin.occupancy.index')->withFragment("resident-$occupancy")
            ->with('reviewSearch', $request->string('recordSearch')->toString());

        try {
            $role = $request->validate([
                'role' => 'required|in:resident_owner,primary_tenant,owner_member,tenant_member',
                'verified' => 'accepted',
            ], ['verified.accepted' => 'Tick the verification box before confirming the role.'])['role'];
            $this->assignHouseholdRole($occupancy, $role);
        } catch (ValidationException $error) {
            // The Livewire directory resets its form error bag when it mounts.
            return $redirect->with('roleReview', [
                'occupancy' => $occupancy,
                'role' => $request->input('role'),
                'messages' => $error->validator->errors()->all(),
            ]);
        }

        return $redirect->with('status', 'Household role verified.')->with('verifiedOccupancy', $occupancy);
    }

    private function assignHouseholdRole(int $occupancy, string $role): void
    {
        DB::transaction(function () use ($occupancy, $role) {
            $record = Occupancy::lockForUpdate()->findOrFail($occupancy);
            if ($record->end_date || $record->household_role) {
                throw ValidationException::withMessages(['role' => 'This record has already been verified or ended. Check the current status.']);
            }
            $property = $record->property()->lockForUpdate()->firstOrFail();
            $household = Household::where('property_id', $property->id)->whereKey($record->occupant?->household_id)->first();
            $user = $record->resident ?? $record->occupant?->user;
            if (! $record->occupant) {
                throw ValidationException::withMessages(['role' => 'This record has no linked occupant. Edit the resident details first.']);
            }
            if (! $household) {
                throw ValidationException::withMessages(['role' => 'The resident is not linked to a household at this property. Check the property and household links.']);
            }
            if ($record->occupant->user_id && $record->occupant->user_id !== $user?->id) {
                throw ValidationException::withMessages(['role' => 'The resident and occupant link to different or unavailable portal accounts. Check both account links.']);
            }
            if ($record->occupant->occupancies()->whereNull('end_date')->count() > 1) {
                throw ValidationException::withMessages(['role' => 'This occupant has multiple active residence records. Review the duplicate or previous occupancy first.']);
            }
            $active = Occupancy::where('property_id', $property->id)->whereNull('end_date')->whereNotNull('household_role');
            $tenant = (clone $active)->where('household_role', 'primary_tenant')->first();
            $owner = (clone $active)->where('household_role', 'resident_owner')->first();
            $manager = in_array($role, ['primary_tenant', 'resident_owner'], true);
            $problem = match (true) {
                $manager && ! $user => 'Link this resident to a portal account before assigning a household manager.',
                $manager && ! $user->canAccessPortal() => 'The linked portal account does not have active access. Check its registration status.',
                $user && (clone $active)->where('resident_id', $user->id)->exists() => 'This account already has a verified role at this property. Check the other resident record.',
                $role === 'resident_owner' && $tenant => 'This property has an active primary tenant. Review the tenancy before confirming a resident owner.',
                $role === 'resident_owner' && ! Access::owners($property->id)->where('owner_id', $user->id)->exists() => 'No current ownership record links this account to this property. Check the owner, property and dates in Ownerships. The Owner label alone does not verify ownership.',
                $role === 'primary_tenant' && $active->exists() => 'This property already has a verified household. Review the existing residents before confirming a primary tenant.',
                $role === 'owner_member' && $owner?->household_id !== $household->id => 'Verify a resident owner in this household before adding an owner household member.',
                $role === 'tenant_member' && $tenant?->household_id !== $household->id => 'Verify a primary tenant in this household before adding a tenant household member.',
                $household->primary_contact_id && ! $owner && ! $tenant && $household->primary_contact_id !== $user?->id => 'A different account is the primary contact. Check the primary contact in Households before confirming this role.',
                default => null,
            };
            if ($problem) {
                throw ValidationException::withMessages(['role' => $problem]);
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
