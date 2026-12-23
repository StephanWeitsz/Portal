<?php

namespace Packages\Posts\Policies;

use Packages\Marketplace\Models\MarketplaceFeePayment;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunitySetting;
use App\Models\User;
use Packages\Posts\Support\CommunityAccess;

class CommunityPostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CommunityPost $post): bool
    {
        return $post->moderation_status === ModerationStatus::Approved
            || $post->user_id === $user->getKey()
            || CommunityAccess::canModerate($user);
    }

    public function create(User $user): bool
    {
        return ! CommunitySetting::postingDisabled() || CommunityAccess::canModerate($user);
    }

    public function createType(User $user, PostType $type): bool
    {
        return ($type !== PostType::MarketplaceAd || MarketplaceFeePayment::canPost($user))
            && $this->create($user) && (! $type->committeeOnly() || CommunityAccess::canPostCommitteeContent($user));
    }

    public function update(User $user, CommunityPost $post): bool
    {
        return CommunityAccess::canModerate($user)
            || ($post->type === PostType::MarketplaceAd && $post->user_id === $user->getKey());
    }

    public function delete(User $user, CommunityPost $post): bool
    {
        return $this->update($user, $post);
    }

    public function moderate(User $user): bool
    {
        return CommunityAccess::canModerate($user);
    }

    public function feature(User $user, CommunityPost $post): bool
    {
        return CommunityAccess::canModerate($user);
    }

    public function react(User $user, CommunityPost $post): bool
    {
        return $this->view($user, $post);
    }

    public function report(User $user, CommunityPost $post): bool
    {
        return $this->view($user, $post) && $post->user_id !== $user->getKey();
    }
}
