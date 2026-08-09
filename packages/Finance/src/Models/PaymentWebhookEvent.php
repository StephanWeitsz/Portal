<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;

class PaymentWebhookEvent extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['provider', 'event_id', 'type', 'status', 'processed_at', 'error'];

    protected $fillable = [
        'provider',
        'event_id',
        'event_type',
        'payload',
        'status',
        'error',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];
}
