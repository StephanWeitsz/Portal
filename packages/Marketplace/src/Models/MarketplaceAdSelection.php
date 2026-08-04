<?php

namespace Packages\Marketplace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Posts\Models\CommunityPost;

#[Fillable([
    'community_post_id',
    'user_id',
    'selected_at',
    'note',
])]
class MarketplaceAdSelection extends Model
{
    use LogsAuditActivity;

    protected string $auditLogName = 'marketplace';

    protected array $auditLogAttributes = ['community_post_id', 'user_id', 'selected_at', 'note'];

    protected function casts(): array
    {
        return [
            'selected_at' => 'datetime',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
