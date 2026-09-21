<?php

namespace Packages\Posts\Services;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunitySetting;
use App\Models\User;
use Packages\Posts\Support\CommunityAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class CommunityModerationWorkflow
{
    public function prepareForSubmission(CommunityPost $post, User $actor): CommunityPost
    {
        if (CommunitySetting::postingDisabled() && ! CommunityAccess::canModerate($actor)) {
            throw ValidationException::withMessages(['posting' => 'Community posting is currently disabled.']);
        }

        if ($post->type === PostType::MarketplaceAd) {
            $this->enforceMarketplaceLimit($actor, $post);
            $post->expires_at ??= now()->addDays(7);
            $post->moderation_status = ModerationStatus::Approved;
            $post->published_at ??= now();
            return $post;
        }

        if ($post->type->committeeOnly() && ! CommunityAccess::canPostCommitteeContent($actor)) {
            throw new AuthorizationException('Only committee members and admins may publish this post type.');
        }

        $post->moderation_status = CommunityAccess::canModerate($actor) ? ModerationStatus::Approved : ModerationStatus::Pending;
        $post->published_at = $post->moderation_status === ModerationStatus::Approved ? now() : null;

        return $post;
    }

    public function approve(CommunityPost $post, User $moderator, ?string $note = null): void
    {
        throw_unless(CommunityAccess::canModerate($moderator), AuthorizationException::class);
        $post->markApproved($moderator, $note);

        activity('moderation')
            ->causedBy($moderator)
            ->performedOn($post)
            ->withProperties(['note' => $note])
            ->log('community post approved');
    }

    public function reject(CommunityPost $post, User $moderator, ?string $note = null): void
    {
        throw_unless(CommunityAccess::canModerate($moderator), AuthorizationException::class);
        $post->markRejected($moderator, $note);

        activity('moderation')
            ->causedBy($moderator)
            ->performedOn($post)
            ->withProperties(['note' => $note])
            ->log('community post rejected');
    }

    public function hide(CommunityPost $post, User $moderator, ?string $note = null): void
    {
        throw_unless(CommunityAccess::canModerate($moderator), AuthorizationException::class);
        $post->forceFill([
            'moderation_status' => ModerationStatus::Hidden,
            'moderated_by' => $moderator->getKey(),
            'moderated_at' => now(),
            'moderation_note' => $note,
        ])->save();

        activity('moderation')
            ->causedBy($moderator)
            ->performedOn($post)
            ->withProperties(['note' => $note])
            ->log('community post hidden');
    }

    private function enforceMarketplaceLimit(User $actor, CommunityPost $post): void
    {
        $activeAds = CommunityPost::query()
            ->marketplace()
            ->where('user_id', $actor->getKey())
            ->where('id', '!=', $post->getKey())
            ->whereIn('moderation_status', [ModerationStatus::Pending, ModerationStatus::Approved])
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();

        if ($activeAds >= CommunitySetting::maxActiveMarketplaceAds()) {
            throw ValidationException::withMessages(['marketplace' => 'You have reached the active marketplace ad limit.']);
        }
    }
}
