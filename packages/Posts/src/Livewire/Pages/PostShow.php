<?php

namespace Packages\Posts\Livewire\Pages;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\ReactionType;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunityPostComment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class PostShow extends Component
{
    use AuthorizesRequests;

    public CommunityPost $post;
    public string $comment = '';
    public string $reportReason = 'spam';
    public string $reportDetails = '';

    public function mount(CommunityPost $post): void
    {
        $this->authorize('view', $post);
        $this->post = $post;
    }

    public function react(string $type): void
    {
        $reactionType = ReactionType::tryFrom($type);
        abort_if($reactionType === null, 422);
        $this->authorize('react', $this->post);
        $this->post->reactions()->updateOrCreate(['user_id' => auth()->id()], ['type' => $reactionType]);
    }

    public function removeReaction(): void
    {
        $this->post->reactions()->where('user_id', auth()->id())->delete();
    }

    public function addComment(): void
    {
        $this->validate(['comment' => ['required', 'string', 'max:2000']]);
        $this->authorize('create', [CommunityPostComment::class, $this->post]);
        $this->post->comments()->create(['user_id' => auth()->id(), 'body' => $this->comment, 'moderation_status' => ModerationStatus::Approved]);
        $this->reset('comment');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->post->comments()->findOrFail($commentId);
        $this->authorize('delete', $comment);
        $comment->delete();
    }

    public function report(): void
    {
        $this->validate([
            'reportReason' => ['required', 'string', 'max:80'],
            'reportDetails' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->authorize('report', $this->post);
        $this->post->reports()->updateOrCreate(['user_id' => auth()->id()], [
            'reason' => $this->reportReason,
            'details' => $this->reportDetails,
            'status' => ModerationStatus::Pending,
        ]);
        $this->reset('reportDetails');
        session()->flash('community-status', 'Report submitted for moderation.');
    }

    public function render()
    {
        $this->post->load(['author', 'images', 'comments.author', 'reactions']);

        return view('posts::livewire.pages.post-show', [
            'reactionTypes' => ReactionType::cases(),
            'reactionCounts' => $this->post->reactions->groupBy(fn ($reaction) => $reaction->type->value)->map->count(),
        ]);
    }
}
