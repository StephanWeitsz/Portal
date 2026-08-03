<?php

namespace Packages\Posts\Models;

use Packages\Posts\Enums\ReactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPostReaction extends Model
{
    protected $fillable = ['community_post_id', 'user_id', 'type'];

    protected $casts = ['type' => ReactionType::class];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }
}
