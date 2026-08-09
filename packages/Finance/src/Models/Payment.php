<?php

namespace Packages\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use HasFactory, LogsAuditActivity;

    public const TYPE_ONCE_OFF = 'once_off';
    public const TYPE_RECURRING = 'recurring';
    public const TYPE_EFT = 'eft';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PAID = 'paid';
    public const STATUS_PARTIALLY_ALLOCATED = 'partially_allocated';
    public const STATUS_UNALLOCATED = 'unallocated';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVERSED = 'reversed';


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['user_id', 'payment_method_id', 'reference', 'external_reference', 'provider', 'type', 'status', 'amount', 'allocated_amount', 'currency', 'paid_at', 'failed_at', 'reversed_at', 'failure_code', 'metadata'];

    protected $fillable = [
        'user_id',
        'payment_method_id',
        'reference',
        'external_reference',
        'provider',
        'type',
        'status',
        'amount',
        'allocated_amount',
        'currency',
        'paid_at',
        'failed_at',
        'reversed_at',
        'failure_code',
        'failure_message',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'allocated_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'reversed_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class);
    }

    public function getBalanceAttribute(): string
    {
        return number_format((float) $this->amount - (float) $this->allocated_amount, 2, '.', '');
    }
}
