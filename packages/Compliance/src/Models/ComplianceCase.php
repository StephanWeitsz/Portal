<?php

namespace Packages\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Compliance\States\ComplianceCaseState;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'resident_id',
    'created_by_id',
    'assigned_to_id',
    'type',
    'state',
    'title',
    'description',
    'rule_reference',
    'occurred_on',
    'reviewed_at',
    'resolved_at',
    'escalated_at',
])]
class ComplianceCase extends Model
{
    use LogsActivity, SoftDeletes;

    public const TYPE_WARNING = 'warning';

    public const TYPE_VIOLATION = 'violation';

    public static function types(): array
    {
        return [
            self::TYPE_WARNING => 'Warning',
            self::TYPE_VIOLATION => 'Violation',
        ];
    }

    public static function states(): array
    {
        return [
            'open' => 'Open',
            'under_review' => 'Under Review',
            'resolved' => 'Resolved',
            'escalated' => 'Escalated',
        ];
    }

    protected function casts(): array
    {
        return [
            'state' => ComplianceCaseState::class,
            'occurred_on' => 'date',
            'reviewed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('compliance')
            ->logOnly(['resident_id', 'assigned_to_id', 'type', 'state', 'title', 'rule_reference', 'occurred_on'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "compliance case {$event}");
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('compliance.update') || $user->can('compliance.approve')) {
            return $query;
        }

        return $query->where('resident_id', $user->id);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('rule_reference', 'like', "%{$term}%");
        });
    }

    public function scopeType(Builder $query, ?string $type): Builder
    {
        if (blank($type) || $type === 'all') {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeState(Builder $query, ?string $state): Builder
    {
        if (blank($state) || $state === 'all') {
            return $query;
        }

        return $query->where('state', $state);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplianceCaseAttachment::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ComplianceCaseResponse::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(ComplianceFine::class);
    }

    public function notices(): HasMany
    {
        return $this->hasMany(ComplianceNotice::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(Activity::class, 'subject_id')->where('subject_type', self::class)->latest();
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? str($this->type)->headline()->toString();
    }
}
