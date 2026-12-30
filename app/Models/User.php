<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Committee\Models\CommitteeMemberProfile;
use Packages\Households\Models\Household;
use Packages\Incidents\Models\IncidentReport;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Ownerships\Models\Ownership;
use Packages\Queries\Models\QueryTicket;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'access_status'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    protected string $auditLogName = 'roles';

    protected array $auditLogAttributes = ['name', 'email', 'email_verified_at'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsAuditActivity, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function households(): BelongsToMany
    {
        return $this->belongsToMany(Household::class)
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function primaryContactHouseholds(): HasMany
    {
        return $this->hasMany(Household::class, 'primary_contact_id');
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(Ownership::class, 'owner_id');
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class, 'resident_id');
    }

    public function occupantProfile(): HasOne
    {
        return $this->hasOne(Occupant::class);
    }

    public function queryTickets(): HasMany
    {
        return $this->hasMany(QueryTicket::class, 'resident_id');
    }

    public function assignedQueryTickets(): HasMany
    {
        return $this->hasMany(QueryTicket::class, 'assigned_to_id');
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'reported_by_id');
    }

    public function assignedIncidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'assigned_to_id');
    }

    public function committeeProfile()
    {
        return $this->hasOne(CommitteeMemberProfile::class);
    }


    public function residentApplications(): HasMany
    {
        return $this->hasMany(ResidentApplication::class);
    }

    public function canAccessPortal(): bool
    {
        return $this->access_status === 'approved'
            || $this->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent', 'committee-member'])
            || (! $this->residentApplications()->exists() && blank($this->access_status));
    }

    public function canViewAllCommunityData(): bool
    {
        return $this->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent', 'committee-member'])
            || $this->hasExistingPermission('properties.create')
            || $this->hasExistingPermission('properties.update')
            || $this->hasExistingPermission('properties.delete')
            || $this->hasExistingPermission('ownerships.approve')
            || $this->hasExistingPermission('occupancy.approve')
            || $this->hasExistingPermission('vehicles.approve');
    }

    /**
     * @return Collection<int, int>
     */
    public function linkedPropertyIds(): Collection
    {
        $householdPropertyIds = $this->households()
            ->join('properties', 'properties.id', '=', 'households.property_id')
            ->pluck('properties.id');

        $primaryContactPropertyIds = $this->primaryContactHouseholds()
            ->join('properties', 'properties.id', '=', 'households.property_id')
            ->pluck('properties.id');

        return $this->ownerships()->whereNull('end_date')->pluck('property_id')
            ->merge($this->occupancies()->whereNull('end_date')->pluck('property_id'))
            ->merge($this->occupantProfile?->occupancies()->whereNull('end_date')->pluck('property_id') ?? collect())
            ->merge($householdPropertyIds)
            ->merge($primaryContactPropertyIds)
            ->filter()
            ->unique()
            ->values();
    }

    public function residentPropertyIds(): Collection
    {
        $active = Occupancy::whereNotNull('household_role')->whereNull('end_date');
        $managed = (clone $active)->pluck('property_id');

        return $this->linkedPropertyIds()->diff($managed)
            ->merge($active->where('resident_id', $this->id)->pluck('property_id'))->unique()->values();
    }

    private function hasExistingPermission(string $permission): bool
    {
        $guard = $this->guard_name ?? config('auth.defaults.guard', 'web');

        return Permission::query()
            ->where('name', $permission)
            ->where('guard_name', $guard)
            ->exists()
            && $this->can($permission);
    }
}
