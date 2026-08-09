<?php

namespace Packages\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentImport extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['uploaded_by', 'source', 'disk', 'path', 'status', 'total_rows', 'processed_rows', 'matched_rows', 'failed_rows', 'errors', 'started_at', 'finished_at'];

    protected $fillable = [
        'uploaded_by',
        'source',
        'disk',
        'path',
        'status',
        'total_rows',
        'processed_rows',
        'matched_rows',
        'failed_rows',
        'errors',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'errors' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
