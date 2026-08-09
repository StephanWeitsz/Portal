<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingCharge extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['billing_account_id', 'billing_cycle_id', 'type', 'description', 'charge_date', 'due_date', 'amount', 'balance', 'status', 'metadata'];

    protected $fillable = [
        'billing_account_id',
        'billing_cycle_id',
        'type',
        'description',
        'charge_date',
        'due_date',
        'amount',
        'balance',
        'status',
        'metadata',
    ];

    protected $casts = [
        'charge_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(BillingAccount::class, 'billing_account_id');
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(BillingCycle::class, 'billing_cycle_id');
    }
}
