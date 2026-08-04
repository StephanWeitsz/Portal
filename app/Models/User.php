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
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Packages\Committee\Models\CommitteeMemberProfile;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Occupancy\Models\Occupancy;
use Packages\Ownerships\Models\Ownership;
use Packages\Queries\Models\QueryTicket;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    protected string $auditLogName = 'roles';

    protected array $auditLogAttributes = ['name', 'email', 'email_verified_at'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsAuditActivity, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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

    public function committeeProfile()
    {
        return $this->hasOne(CommitteeMemberProfile::class);
    }
}
