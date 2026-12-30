<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Packages\Properties\Models\Property;

#[Fillable([
    'user_id',
    'property_id',
    'status',
    'applicant_name',
    'applicant_email',
    'phone',
    'id_number',
    'relationship',
    'occupancy_type',
    'owner_residence',
    'application_notes',
    'proof_disk',
    'proof_path',
    'proof_original_name',
    'review_notes',
    'reviewed_by_id',
    'submitted_at',
    'reviewed_at',
])]
class ResidentApplication extends Model
{
    use HasFactory;

    public const RESIDENCE = [
        'resident' => 'Yes, I live here',
        'rented' => 'No, the property is rented out',
        'vacant' => 'No, the property is vacant',
        'other' => 'No, other',
    ];

    public static function registrationOccupancyTypes(): array
    {
        return ['owner' => __('Property Owner'), 'tenant' => __('Primary Tenant')];
    }

    public static function verificationStatuses(): array
    {
        return [
            'pending' => __('Awaiting verification'),
            'approved' => __('Verified'),
            'rejected' => __('Unable to verify'),
        ];
    }

    public function statusLabel(): string
    {
        return self::verificationStatuses()[$this->status] ?? str($this->status)->headline()->toString();
    }

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function proofUrl(): ?string
    {
        if (! $this->proof_disk || ! $this->proof_path) {
            return null;
        }

        return Storage::disk($this->proof_disk)->url($this->proof_path);
    }
}
