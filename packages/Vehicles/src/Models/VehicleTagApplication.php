<?php

namespace Packages\Vehicles\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Vehicles\States\VehicleTagState;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'resident_id',
    'household_id',
    'occupant_id',
    'approved_by_id',
    'rejected_by_id',
    'collected_by_id',
    'make',
    'model',
    'color',
    'plate_number',
    'application_reason',
    'other_reason',
    'replaced_plate_number',
    'state',
    'rejection_reason',
    'tag_number',
    'tag_fee_amount',
    'fee_received_at',
    'approval_notification_sent_at',
    'confirmation_disk',
    'confirmation_path',
    'qr_code_payload',
    'qr_code_path',
    'approved_at',
    'rejected_at',
    'collected_at',
])]
class VehicleTagApplication extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'state' => VehicleTagState::class,
            'tag_fee_amount' => 'decimal:2',
            'fee_received_at' => 'datetime',
            'approval_notification_sent_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'collected_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('vehicles')
            ->logOnly(['resident_id', 'household_id', 'occupant_id', 'make', 'model', 'color', 'plate_number', 'application_reason', 'other_reason', 'replaced_plate_number', 'state', 'rejection_reason', 'tag_number', 'tag_fee_amount', 'fee_received_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "vehicle tag application {$event}");
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id');
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function occupant(): BelongsTo
    {
        return $this->belongsTo(Occupant::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by_id');
    }

    public function vehicleDescription(): string
    {
        return trim("{$this->color} {$this->make} {$this->model}");
    }

    public function hasConfirmation(): bool
    {
        return filled($this->confirmation_disk) && filled($this->confirmation_path);
    }

    public function reasonLabel(): string
    {
        return match ($this->application_reason) {
            'replacement_window' => 'Replacement window',
            'replaced_car' => 'Replaced the car',
            'other' => $this->other_reason ?: 'Other',
            default => 'New',
        };
    }
}
