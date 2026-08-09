<?php

namespace Packages\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringPayment extends Model
{
    use HasFactory, LogsAuditActivity;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_FAILED = 'failed';


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['user_id', 'payment_method_id', 'amount', 'currency', 'frequency', 'status', 'starts_on', 'next_run_on', 'ends_on', 'failed_attempts', 'last_run_at', 'metadata'];

    protected $fillable = [
        'user_id',
        'payment_method_id',
        'amount',
        'currency',
        'frequency',
        'status',
        'starts_on',
        'next_run_on',
        'ends_on',
        'failed_attempts',
        'last_run_at',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'starts_on' => 'date',
        'next_run_on' => 'date',
        'ends_on' => 'date',
        'last_run_at' => 'datetime',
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
}
