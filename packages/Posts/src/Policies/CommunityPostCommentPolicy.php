<?php

namespace Packages\Posts\Policies;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunityPostComment;
use App\Models\User;
use Packages\Posts\Support\CommunityAccess;

class CommunityPostCommentPolicy
{
    public function create(User $user, CommunityPost $post): bool
    {
        return $post->comments_enabled && $post->moderation_status === ModerationStatus::Approved;
    }

    public function update(User $user, CommunityPostComment $comment): bool
    {
        return $comment->user_id === $user->getKey() || CommunityAccess::canModerate($user);
    }

    public function delete(User $user, CommunityPostComment $comment): bool
    {
        return $this->update($user, $comment);
    }
}
