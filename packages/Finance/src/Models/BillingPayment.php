<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Packages\Audit\Concerns\LogsAuditActivity;

class BillingPayment extends Model
{
    use HasFactory, LogsAuditActivity;

    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['billing_account_id', 'recorded_by_id', 'payment_date', 'amount', 'reference', 'method', 'notes', 'proof_disk', 'proof_path', 'proof_original_name', 'proof_mime_type', 'proof_size', 'allocations'];

    protected $fillable = [
        'billing_account_id',
        'recorded_by_id',
        'payment_date',
        'amount',
        'reference',
        'method',
        'notes',
        'proof_disk',
        'proof_path',
        'proof_original_name',
        'proof_mime_type',
        'proof_size',
        'allocations',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'proof_size' => 'integer',
    ];

    protected function allocations(): Attribute
    {
        return Attribute::make(
            get: fn ($value): array => collect(json_decode($value ?: '[]', true))
                ->map(fn (array $allocation): array => array_replace($allocation, [
                    'amount' => (float) ($allocation['amount'] ?? 0),
                ]))
                ->all(),
            set: fn ($value): string => json_encode($value ?: []),
        );
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(BillingAccount::class, 'billing_account_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by_id');
    }
}
