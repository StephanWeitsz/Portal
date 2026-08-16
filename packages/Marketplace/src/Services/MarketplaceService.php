<?php

namespace Packages\Marketplace\Services;

use App\Models\User;
use Packages\Core\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Packages\Marketplace\Contracts\MarketplaceServiceContract;
use Packages\Marketplace\DTOs\MarketplaceData;
use Packages\Marketplace\Models\MarketplaceAdSelection;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;

class MarketplaceService extends BaseService implements MarketplaceServiceContract
{
    public function moduleName(): string
    {
        return 'Marketplace';
    }

    public function activeAds(?string $search = null): LengthAwarePaginator
    {
        return CommunityPost::query()
            ->with(['author', 'images', 'marketplaceSelections.user'])
            ->withCount('reactions')
            ->where('type', PostType::MarketplaceAd)
            ->where('moderation_status', ModerationStatus::Approved)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when(filled($search), function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(12);
    }

    public function userAds(User $user): LengthAwarePaginator
    {
        return CommunityPost::query()
            ->with(['images', 'marketplaceSelections.user'])
            ->where('type', PostType::MarketplaceAd)
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(6, ['*'], 'my_ads_page');
    }

    public function selectAd(CommunityPost $ad, User $user, MarketplaceData $data): MarketplaceAdSelection
    {
        abort_unless($ad->type === PostType::MarketplaceAd, 404);
        abort_unless($ad->moderation_status === ModerationStatus::Approved, 404);
        abort_if($ad->expires_at !== null && $ad->expires_at->isPast(), 404);

        return MarketplaceAdSelection::query()->updateOrCreate(
            [
                'community_post_id' => $ad->getKey(),
                'user_id' => $user->getKey(),
            ],
            [
                'selected_at' => now(),
                'note' => $data->note,
            ],
        );
    }

    public function removeSelection(CommunityPost $ad, User $user): void
    {
        MarketplaceAdSelection::query()
            ->where('community_post_id', $ad->getKey())
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
