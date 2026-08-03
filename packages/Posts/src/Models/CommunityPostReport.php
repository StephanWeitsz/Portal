<?php

namespace Packages\Posts\Models;

use App\Models\User;
use Packages\Posts\Enums\ModerationStatus;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPostReport extends Model
{
    use LogsAuditActivity;


    protected string $auditLogName = 'moderation';

    protected array $auditLogAttributes = ['community_post_id', 'user_id', 'reason', 'details', 'status', 'resolved_by', 'resolved_at', 'resolution_note'];

    protected $fillable = ['community_post_id', 'user_id', 'reason', 'details', 'status', 'resolved_by', 'resolved_at', 'resolution_note'];

    protected $casts = ['status' => ModerationStatus::class, 'resolved_at' => 'datetime'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
