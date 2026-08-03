<?php

namespace Packages\Posts\Models;

use App\Models\User;
use Packages\Posts\Enums\ModerationStatus;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityPostComment extends Model
{
    use LogsAuditActivity, SoftDeletes;


    protected string $auditLogName = 'moderation';

    protected array $auditLogAttributes = ['community_post_id', 'user_id', 'body', 'moderation_status', 'hidden_by', 'hidden_at'];

    protected $fillable = ['community_post_id', 'user_id', 'body', 'moderation_status', 'hidden_by', 'hidden_at'];

    protected $casts = ['moderation_status' => ModerationStatus::class, 'hidden_at' => 'datetime'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
