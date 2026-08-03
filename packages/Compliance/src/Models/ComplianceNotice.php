<?php

namespace Packages\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'compliance_case_id',
    'sent_by_id',
    'type',
    'subject',
    'body',
    'sent_at',
])]
class ComplianceNotice extends Model
{
    use LogsAuditActivity;

    protected string $auditLogName = 'compliance';

    protected array $auditLogAttributes = ['compliance_case_id', 'sent_by_id', 'type', 'subject', 'body', 'sent_at'];

    public const TYPE_WARNING = 'warning';

    public const TYPE_FINE = 'fine';

    public const TYPE_RESOLUTION = 'resolution';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function complianceCase(): BelongsTo
    {
        return $this->belongsTo(ComplianceCase::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_id');
    }
}
