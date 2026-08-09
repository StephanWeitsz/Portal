<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingInvoice extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['invoice_number', 'billing_account_id', 'billing_cycle_id', 'issue_date', 'due_date', 'subtotal', 'total', 'balance', 'status', 'metadata'];

    protected $fillable = [
        'invoice_number',
        'billing_account_id',
        'billing_cycle_id',
        'issue_date',
        'due_date',
        'subtotal',
        'total',
        'balance',
        'status',
        'pdf_path',
        'metadata',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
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

    public function lines(): HasMany
    {
        return $this->hasMany(BillingInvoiceLine::class);
    }
}
