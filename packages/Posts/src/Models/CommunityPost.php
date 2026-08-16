<?php

namespace Packages\Posts\Models;

use App\Models\User;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityPost extends Model
{
    use HasFactory, LogsAuditActivity, SoftDeletes;


    protected string $auditLogName = 'moderation';

    protected array $auditLogAttributes = ['user_id', 'type', 'visibility', 'title', 'body', 'metadata', 'moderation_status', 'moderated_by', 'moderated_at', 'moderation_note', 'featured', 'comments_enabled', 'expires_at', 'published_at'];

    protected $fillable = [
        'user_id', 'type', 'visibility', 'title', 'body', 'metadata', 'moderation_status',
        'moderated_by', 'moderated_at', 'moderation_note', 'featured',
        'comments_enabled', 'expires_at', 'published_at',
    ];

    protected $casts = [
        'type' => PostType::class,
        'metadata' => 'array',
        'moderation_status' => ModerationStatus::class,
        'moderated_at' => 'datetime',
        'featured' => 'boolean',
        'comments_enabled' => 'boolean',
        'expires_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CommunityPostImage::class)->orderBy('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityPostComment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityPostReaction::class);
    }

    public function pollVotes(): HasMany
    {
        return $this->hasMany(CommunityPostPollVote::class);
    }

    public function marketplaceSelections(): HasMany
    {
        return $this->hasMany(\Packages\Marketplace\Models\MarketplaceAdSelection::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommunityPostReport::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('moderation_status', ModerationStatus::Approved)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    public function scopeMarketplace(Builder $query): Builder
    {
        return $query->where('type', PostType::MarketplaceAd);
    }

    public function markApproved(User $moderator, ?string $note = null): void
    {
        $this->forceFill([
            'moderation_status' => ModerationStatus::Approved,
            'moderated_by' => $moderator->getKey(),
            'moderated_at' => now(),
            'moderation_note' => $note,
            'published_at' => $this->published_at ?? now(),
        ])->save();
    }

    public function markRejected(User $moderator, ?string $note = null): void
    {
        $this->forceFill([
            'moderation_status' => ModerationStatus::Rejected,
            'moderated_by' => $moderator->getKey(),
            'moderated_at' => now(),
            'moderation_note' => $note,
        ])->save();
    }

    public function expire(): void
    {
        $this->forceFill(['moderation_status' => ModerationStatus::Expired, 'expires_at' => $this->expires_at ?? now()])->save();
    }
}
