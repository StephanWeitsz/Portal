<?php

namespace Packages\Occupancy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Households\Models\Household;
use Packages\Vehicles\Models\VehicleTagApplication;

#[Fillable(['household_id', 'user_id', 'name', 'email', 'phone', 'id_number', 'relationship', 'notes'])]
class Occupant extends Model
{
    protected string $auditLogName = 'occupancy';

    protected array $auditLogAttributes = ['household_id', 'user_id', 'name', 'email', 'phone', 'id_number', 'relationship', 'notes'];

    use HasFactory, LogsAuditActivity, SoftDeletes;

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }

    public function vehicleTagApplications(): HasMany
    {
        return $this->hasMany(VehicleTagApplication::class);
    }

    public function displayName(): string
    {
        return $this->name ?: ($this->user?->name ?? 'Occupant');
    }
}
