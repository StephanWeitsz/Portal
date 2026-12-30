<?php

namespace Packages\Households\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

#[Fillable(['property_id', 'household_name', 'payment_status', 'primary_contact_id'])]
class Household extends Model
{
    protected string $auditLogName = 'households';

    protected array $auditLogAttributes = ['property_id', 'household_name', 'payment_status', 'primary_contact_id'];

    use HasFactory, LogsAuditActivity, SoftDeletes;

    public function hasManagedResidents(): bool
    {
        return \Packages\Occupancy\Models\Occupancy::where('household_id', $this->id)
            ->whereNotNull('household_role')->whereNull('end_date')->exists();
    }

    protected static function booted(): void
    {
        static::deleting(function (self $household) {
            if ($household->hasManagedResidents()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['household' => 'End active household records before deactivating this household.']);
            }
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_contact_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(Occupant::class);
    }
}
