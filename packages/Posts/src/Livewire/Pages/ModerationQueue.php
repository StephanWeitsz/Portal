<?php

namespace Packages\Posts\Livewire\Pages;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Services\CommunityModerationWorkflow;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class ModerationQueue extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $status = 'pending';
    public string $note = '';

    public function mount(): void
    {
        $this->authorize('moderate', CommunityPost::class);
    }

    public function approve(int $postId, CommunityModerationWorkflow $workflow): void
    {
        $workflow->approve(CommunityPost::query()->findOrFail($postId), auth()->user(), $this->note);
        $this->reset('note');
    }

    public function reject(int $postId, CommunityModerationWorkflow $workflow): void
    {
        $workflow->reject(CommunityPost::query()->findOrFail($postId), auth()->user(), $this->note);
        $this->reset('note');
    }

    public function hide(int $postId, CommunityModerationWorkflow $workflow): void
    {
        $workflow->hide(CommunityPost::query()->findOrFail($postId), auth()->user(), $this->note);
        $this->reset('note');
    }

    public function toggleFeatured(int $postId): void
    {
        $post = CommunityPost::query()->findOrFail($postId);
        $this->authorize('feature', $post);
        $post->forceFill(['featured' => ! $post->featured])->save();
    }

    public function render()
    {
        return view('posts::livewire.pages.moderation-queue', [
            'statuses' => ModerationStatus::cases(),
            'posts' => CommunityPost::query()
                ->with(['author', 'reports'])
                ->withCount('reports')
                ->when($this->status !== 'all', fn ($query) => $query->where('moderation_status', $this->status))
                ->latest()
                ->paginate(12),
        ]);
    }
}
