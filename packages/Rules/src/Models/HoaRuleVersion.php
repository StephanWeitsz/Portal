<?php

namespace Packages\Rules\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'version',
    'category',
    'title',
    'description',
    'effective_date',
    'status',
    'changed_by_id',
])]
class HoaRuleVersion extends Model
{
    use LogsAuditActivity;

    protected string $auditLogName = 'rules';

    protected array $auditLogAttributes = ['hoa_rule_id', 'version', 'category', 'title', 'description', 'effective_date', 'status', 'changed_by_id'];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(HoaRule::class, 'hoa_rule_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_id');
    }
}
