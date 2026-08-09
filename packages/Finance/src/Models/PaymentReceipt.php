<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['payment_id', 'receipt_number', 'disk', 'path', 'issued_at'];

    protected $fillable = [
        'payment_id',
        'receipt_number',
        'disk',
        'path',
        'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
