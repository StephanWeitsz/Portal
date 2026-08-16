<?php

namespace Packages\Marketplace\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Marketplace\DTOs\MarketplaceData;
use Packages\Marketplace\Models\MarketplaceAdSelection;
use Packages\Marketplace\Services\MarketplaceService;
use Packages\Posts\Models\CommunityPost;

#[Title('Marketplace')]
class MarketplaceAds extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $selectedAdId = null;

    public string $selectionNote = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('marketplace.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectAd(int $adId, MarketplaceService $marketplace): void
    {
        abort_unless(auth()->user()?->can('marketplace.create'), 403);

        $ad = CommunityPost::query()->findOrFail($adId);

        $this->validate([
            'selectionNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $marketplace->selectAd($ad, auth()->user(), new MarketplaceData(
            community_post_id: $ad->id,
            user_id: auth()->id(),
            note: blank($this->selectionNote) ? null : trim($this->selectionNote),
        ));

        $this->selectedAdId = $ad->id;
        $this->selectionNote = '';

        session()->flash('status', 'Interest note sent to the ad owner.');
    }

    public function removeSelection(int $adId, MarketplaceService $marketplace): void
    {
        abort_unless(auth()->user()?->can('marketplace.update'), 403);

        $ad = CommunityPost::query()->findOrFail($adId);

        $marketplace->removeSelection($ad, auth()->user());

        if ($this->selectedAdId === $adId) {
            $this->selectedAdId = null;
        }

        session()->flash('status', 'Marketplace interest removed.');
    }

    public function render(MarketplaceService $marketplace): View
    {
        $ads = $marketplace->activeAds($this->search);
        $selectedAdIds = MarketplaceAdSelection::query()
            ->where('user_id', auth()->id())
            ->whereIn('community_post_id', $ads->getCollection()->pluck('id'))
            ->pluck('community_post_id')
            ->all();

        return view('marketplace::livewire.pages.marketplace-ads', [
            'ads' => $ads,
            'myAds' => $marketplace->userAds(auth()->user()),
            'selectedAdIds' => $selectedAdIds,
        ]);
    }
}
