<?php

namespace Packages\Events\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['community_event_id', 'minutes_before', 'send_at', 'sent_at'])]
class CommunityEventReminder extends Model
{
    protected function casts(): array
    {
        return [
            'send_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CommunityEvent::class, 'community_event_id');
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->whereNull('sent_at')->where('send_at', '<=', now());
    }
}
