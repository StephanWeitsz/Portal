<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingCycle extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['name', 'type', 'period_start', 'period_end', 'due_date', 'status', 'levy_amount', 'penalty_amount', 'interest_rate', 'generated_at', 'posted_at', 'metadata'];

    protected $fillable = [
        'name',
        'type',
        'period_start',
        'period_end',
        'due_date',
        'status',
        'levy_amount',
        'penalty_amount',
        'interest_rate',
        'generated_at',
        'posted_at',
        'metadata',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'levy_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'interest_rate' => 'decimal:4',
        'generated_at' => 'datetime',
        'posted_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function charges(): HasMany
    {
        return $this->hasMany(BillingCharge::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }
}
