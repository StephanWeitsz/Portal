<?php

namespace Packages\Events\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'created_by_id',
    'updated_by_id',
    'title',
    'description',
    'location',
    'starts_at',
    'ends_at',
    'all_day',
    'rsvp_limit',
    'rsvp_closes_at',
    'proxy_voting_enabled',
    'is_published',
    'published_at',
    'calendar_metadata',
])]
class CommunityEvent extends Model
{
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'all_day' => 'boolean',
            'rsvp_closes_at' => 'datetime',
            'proxy_voting_enabled' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'calendar_metadata' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('events')
            ->logOnly(['title', 'location', 'starts_at', 'ends_at', 'rsvp_limit', 'is_published'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "community event {$event}");
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CommunityEventImage::class)->orderBy('sort_order');
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(CommunityEventRsvp::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(CommunityEventReminder::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function confirmedAttendees(): int
    {
        return (int) $this->rsvps()->confirmed()->sum('party_size');
    }

    public function remainingSpots(): ?int
    {
        if ($this->rsvp_limit === null) {
            return null;
        }

        return max(0, $this->rsvp_limit - $this->confirmedAttendees());
    }

    public function rsvpIsOpen(): bool
    {
        return $this->is_published
            && $this->starts_at->isFuture()
            && ($this->rsvp_closes_at === null || $this->rsvp_closes_at->isFuture());
    }

    public function toCalendarEvent(): array
    {
        return [
            'id' => (string) $this->getKey(),
            'title' => $this->title,
            'start' => $this->starts_at?->toIso8601String(),
            'end' => $this->ends_at?->toIso8601String(),
            'allDay' => $this->all_day,
            'url' => route('events.index', ['event' => $this->getKey()]),
            'extendedProps' => [
                'location' => $this->location,
                'rsvpLimit' => $this->rsvp_limit,
                'attendees' => $this->confirmedAttendees(),
                'metadata' => $this->calendar_metadata ?? [],
            ],
        ];
    }
}
