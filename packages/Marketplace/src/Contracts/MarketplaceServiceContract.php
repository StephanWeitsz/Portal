<?php

namespace Packages\Marketplace\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Packages\Marketplace\DTOs\MarketplaceData;
use Packages\Marketplace\Models\MarketplaceAdSelection;
use Packages\Posts\Models\CommunityPost;

interface MarketplaceServiceContract
{
    public function moduleName(): string;

    public function activeAds(?string $search = null): LengthAwarePaginator;

    public function selectAd(CommunityPost $ad, User $user, MarketplaceData $data): MarketplaceAdSelection;

    public function removeSelection(CommunityPost $ad, User $user): void;
}
