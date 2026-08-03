<?php

namespace Packages\Queries\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Packages\Queries\States\QueryTicketState;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['resident_id', 'assigned_to_id', 'category', 'subject', 'description', 'state', 'closed_at'])]
class QueryTicket extends Model
{
    use HasFactory, LogsActivity;

    public const CATEGORIES = [
        'general' => 'General query',
        'maintenance' => 'Maintenance',
        'security' => 'Security',
        'finance' => 'Finance',
        'conduct' => 'Conduct',
        'documents' => 'Documents',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return [
            'state' => QueryTicketState::class,
            'closed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('queries')
            ->logOnly(['category', 'subject', 'description', 'state', 'assigned_to_id', 'closed_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "query ticket {$event}");
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(QueryTicketAttachment::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? str($this->category)->headline()->toString();
    }
}
