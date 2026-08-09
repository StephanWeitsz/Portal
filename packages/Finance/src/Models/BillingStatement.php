<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingStatement extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['statement_number', 'billing_account_id', 'period_start', 'period_end', 'opening_balance', 'charges_total', 'payments_total', 'closing_balance', 'aging', 'transactions', 'generated_at'];

    protected $fillable = [
        'statement_number',
        'billing_account_id',
        'period_start',
        'period_end',
        'opening_balance',
        'charges_total',
        'payments_total',
        'closing_balance',
        'aging',
        'transactions',
        'pdf_path',
        'generated_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'opening_balance' => 'decimal:2',
        'charges_total' => 'decimal:2',
        'payments_total' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'aging' => 'array',
        'transactions' => 'array',
        'generated_at' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(BillingAccount::class, 'billing_account_id');
    }
}
