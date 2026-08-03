<?php

namespace Packages\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'compliance_case_id',
    'issued_by_id',
    'amount',
    'currency',
    'due_on',
    'status',
    'reason',
    'issued_at',
])]
class ComplianceFine extends Model
{
    use LogsAuditActivity;

    protected string $auditLogName = 'compliance';

    protected array $auditLogAttributes = ['compliance_case_id', 'issued_by_id', 'amount', 'currency', 'due_on', 'status', 'reason', 'issued_at'];

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PAID = 'paid';

    public const STATUS_WAIVED = 'waived';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_on' => 'date',
            'issued_at' => 'datetime',
        ];
    }

    public function complianceCase(): BelongsTo
    {
        return $this->belongsTo(ComplianceCase::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }
}
