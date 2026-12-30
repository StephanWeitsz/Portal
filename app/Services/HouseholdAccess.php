<?php

namespace App\Services;

use App\Models\HouseholdInvitation;
use App\Models\ResidentApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;

class HouseholdAccess
{
    public static function owners(int $property)
    {
        return Ownership::where('property_id', $property)->whereNull('end_date')->whereDate('start_date', '<=', today());
    }

    public static function managers(User $user)
    {
        return $user->occupancies()->whereNull('end_date')->whereDate('start_date', '<=', today())
            ->where(function ($q) use ($user) {
                $q->where('household_role', 'primary_tenant')
                    ->orWhere(fn ($q) => $q->where('household_role', 'resident_owner')
                        ->whereIn('property_id', $user->ownerships()->whereNull('end_date')->whereDate('start_date', '<=', today())->select('property_id')));
            });
    }

    public static function members(Occupancy $manager)
    {
        return Occupancy::where('household_id', $manager->household_id)->where('property_id', $manager->property_id)
            ->whereNull('end_date')->whereIn('household_role', ['owner_member', 'tenant_member'])
            ->where('tenancy_id', $manager->household_role === 'primary_tenant' ? $manager->id : null);
    }

    public static function tenancies(User $user)
    {
        $query = Occupancy::where('household_role', 'primary_tenant')->whereNull('end_date');
        if (! $user->hasAnyRole(['managing-agent', 'committee-member'])) {
            $query->whereIn('property_id', $user->ownerships()->whereNull('end_date')->whereDate('start_date', '<=', today())->select('property_id'));
        }

        return $query;
    }

    public static function verify(ResidentApplication $application, array $data): void
    {
        $property = Property::lockForUpdate()->findOrFail($application->property_id);
        $user = $application->user;
        $type = $data['occupancy_type'] ?? $application->occupancy_type;
        $residence = $type === 'owner' ? ($data['owner_residence'] ?? $application->owner_residence) : null;
        if (! isset(ResidentApplication::registrationOccupancyTypes()[$type]) || ($type === 'owner' && ! isset(ResidentApplication::RESIDENCE[$residence]))) {
            throw ValidationException::withMessages(['occupancy_type' => 'Confirm registration type and owner residency before verification.']);
        }
        $application->fill(['occupancy_type' => $type, 'owner_residence' => $residence,
            'relationship' => ResidentApplication::registrationOccupancyTypes()[$type]]);
        if ($type === 'owner') {
            $owners = self::owners($property->id);
            if (! (clone $owners)->where('owner_id', $user->id)->exists()) {
                $remaining = round(100 - $owners->sum('ownership_percentage'), 2);
                $share = $data['ownership_percentage'] ?? ($remaining === 100.0 ? 100 : null);
                if (! $share || $share > $remaining) {
                    throw ValidationException::withMessages(['ownership_percentage' => 'Confirm the ownership share and adjust existing ownership records first.']);
                }
                Ownership::create(['owner_id' => $user->id, 'property_id' => $property->id,
                    'ownership_percentage' => $share, 'start_date' => today()]);
            }
            if ($residence !== 'resident') {
                return;
            }
        }
        $active = Occupancy::where('property_id', $property->id)->whereNull('end_date');
        if ((clone $active)->where(fn ($q) => $q->whereNull('household_role')->orWhere('household_role', 'primary_tenant'))->exists()
            || ($type === 'tenant' && $active->exists())) {
            throw ValidationException::withMessages(['property' => 'Review existing occupancy records or end the current tenancy first.']);
        }
        $household = Household::firstOrCreate(['property_id' => $property->id], [
            'household_name' => trim("{$property->property_number} {$property->street} Household"),
            'payment_status' => 'current',
        ]);
        if ($household->primary_contact_id && $household->primary_contact_id !== $user->id
            && ! self::managers(User::findOrFail($household->primary_contact_id))->where('household_id', $household->id)->exists()) {
            throw ValidationException::withMessages(['property' => 'Review the existing primary contact first.']);
        }
        $household->primary_contact_id ??= $user->id;
        $household->save();
        $household->users()->syncWithoutDetaching([$user->id => ['relationship' => $application->relationship, 'is_primary' => $household->primary_contact_id === $user->id]]);
        $person = Occupant::create(['household_id' => $household->id, 'user_id' => $user->id, 'name' => $user->name,
            'email' => $user->email, 'phone' => $application->phone, 'id_number' => $application->id_number,
            'relationship' => $application->relationship, 'notes' => $application->application_notes]);
        Occupancy::create(['resident_id' => $user->id, 'property_id' => $property->id, 'occupant_id' => $person->id,
            'household_id' => $household->id, 'household_role' => $type === 'owner' ? 'resident_owner' : 'primary_tenant',
            'status' => $type, 'start_date' => today()]);
    }

    public static function cancel(Occupancy $record): void
    {
        HouseholdInvitation::pending()->where('occupancy_id', $record->id)->update(['cancelled_at' => now()]);
    }

    public static function previewAllowed(User $actor, string $email): bool
    {
        return config('mail.mailers.'.config('mail.default').'.transport') === 'log'
            && filled($actor->email) && filled($email)
            && $actor->email === config('household.preview_sender')
            && $email === config('household.preview_recipient');
    }

    public static function invite(Occupancy $record, User $actor): ?array
    {
        $email = $record->occupant->email;
        if (! $email || $record->resident_id) {
            throw ValidationException::withMessages(['email' => 'A resident without a portal account and with an email address is required.']);
        }
        self::cancel($record);
        $token = Str::random(64);
        HouseholdInvitation::create(['occupancy_id' => $record->id, 'email' => $email,
            'invited_by' => $actor->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(72)]);
        $url = route('household.accept', $token);
        if (self::previewAllowed($actor, $email)) {
            // Keep the test link out of shared runtime logs.
            return ['actor' => $actor->id, 'email' => $email, 'token' => $token];
        }
        $address = $record->property->property_number.' '.$record->property->street;
        DB::afterCommit(fn () => Mail::raw("{$actor->name} invited you to the Riebeeck Village portal for {$address}.\n\nAccept within 72 hours using this one-time link:\n{$url}\n\nIf you did not expect this invitation, please contact the managing agent.",
            fn ($mail) => $mail->to($email)->subject('Your household invitation')));

        return null;
    }

    public static function close(Occupancy $record, ?string $date = null): void
    {
        self::cancel($record);
        $record->update(['end_date' => $date ?? today('Africa/Johannesburg')->toDateString()]);
        $household = Household::findOrFail($record->household_id);
        $person = $record->occupant;
        if ($person && ! $person->occupancies()->whereNull('end_date')->exists()) {
            $person->update(['household_id' => null, 'user_id' => null]);
        }
        if ($record->occupant_id) {
            VehicleTagApplication::where('household_id', $household->id)
                ->where('occupant_id', $record->occupant_id)->get()->each->delete();
        }
        if ($user = $record->resident) {
            $household->users()->detach($user->id);
            if ($household->primary_contact_id === $user->id) {
                $household->update(['primary_contact_id' => null]);
            }
            if ($user->fresh()->linkedPropertyIds()->isEmpty() && ! $user->hasAnyRole(['managing-agent', 'committee-member', 'hoa-admin', 'super-admin'])) {
                $user->forceFill(['access_status' => 'ended', 'remember_token' => Str::random(60)])->save();
            }
        }
    }

    public static function processDue(): void
    {
        DB::table('tenancy_endings')->whereNull('processed_at')->where('effective_on', '<=', today('Africa/Johannesburg')->toDateString())
            ->orderBy('id')->each(function ($ending) {
                DB::transaction(function () use ($ending) {
                    $tenant = Occupancy::lockForUpdate()->findOrFail($ending->occupancy_id);
                    if (! DB::table('tenancy_endings')->where('id', $ending->id)->whereNull('processed_at')->update(['processed_at' => now()])) {
                        return;
                    }
                    self::members($tenant)->lockForUpdate()->get()->each(fn ($member) => self::close($member, $ending->effective_on));
                    self::close($tenant, $ending->effective_on);
                    activity('tenancies')->performedOn($tenant)->causedBy($ending->requested_by)
                        ->withProperties(['reason' => $ending->reason, 'effective_on' => $ending->effective_on])->log('Tenancy record ended');
                }, 3);
            });
    }

    public static function schedule(Occupancy $tenant, User $actor, array $data): void
    {
        abort_if(DB::table('tenancy_endings')->where('occupancy_id', $tenant->id)->exists(), 409);
        DB::table('tenancy_endings')->insert([
            'occupancy_id' => $tenant->id, 'requested_by' => $actor->id,
            'effective_on' => $data['effective_on'], 'reason' => $data['reason'],
            'created_at' => now(), 'updated_at' => now(),
        ]);
        activity('tenancies')->performedOn($tenant)->causedBy($actor)->withProperties($data)->log('Tenancy end recorded');
        $address = $tenant->property->property_number.' '.$tenant->property->street;
        $emails = User::whereIn('id', self::owners($tenant->property_id)->select('owner_id'))
            ->orWhere('id', $tenant->resident_id)->orWhereHas('roles', fn ($q) => $q->where('name', 'managing-agent'))
            ->pluck('email')->unique();
        DB::afterCommit(function () use ($emails, $address, $data) {
            foreach ($emails as $email) {
                try {
                    Mail::raw("The tenancy record for {$address} will close on {$data['effective_on']}. Portal access through this tenancy will end for the household. This is a portal record update only. Please contact the managing agent with any questions.",
                        fn ($mail) => $mail->to($email)->subject('End of tenancy record'));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }
}
