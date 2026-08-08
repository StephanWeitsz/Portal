<?php

namespace Packages\Incidents\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Incidents\States\IncidentReportState;
use Packages\Properties\Models\Property;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'reported_by_id',
    'captured_by_id',
    'assigned_to_id',
    'property_id',
    'reporter_name',
    'reporter_contact',
    'category',
    'source',
    'severity',
    'state',
    'title',
    'description',
    'location',
    'reference_number',
    'occurred_at',
    'reported_at',
    'investigating_at',
    'resolved_at',
    'closed_at',
    'actions_taken',
    'resolution',
    'metadata',
])]
class IncidentReport extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const CATEGORIES = [
        'security' => 'Security',
        'maintenance' => 'Maintenance',
        'conduct' => 'Conduct',
        'access_control' => 'Access control',
        'noise' => 'Noise',
        'animal' => 'Animal',
        'vehicle' => 'Vehicle',
        'medical' => 'Medical',
        'other' => 'Other',
    ];

    public const SOURCES = [
        'portal' => 'Portal',
        'whatsapp' => 'WhatsApp',
        'phone' => 'Phone',
        'email' => 'Email',
        'in_person' => 'In person',
        'other' => 'Other',
    ];

    public const SEVERITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    protected function casts(): array
    {
        return [
            'state' => IncidentReportState::class,
            'occurred_at' => 'datetime',
            'reported_at' => 'datetime',
            'investigating_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('incidents')
            ->logOnly(['category', 'source', 'severity', 'state', 'title', 'location', 'assigned_to_id', 'property_id', 'reporter_name'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "incident report {$event}");
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('incidents.assign') || $user->can('incidents.close') || $user->can('incidents.delete')) {
            return $query;
        }

        return $query->where('reported_by_id', $user->id);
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
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhere('reference_number', 'like', "%{$term}%");
        });
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function capturedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(IncidentReportAttachment::class);
    }

    public function reporterDisplayName(): string
    {
        return $this->reporter_name ?: ($this->reportedBy?->name ?? 'Unspecified');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? str($this->category)->headline()->toString();
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? str($this->source)->headline()->toString();
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? str($this->severity)->headline()->toString();
    }
}
