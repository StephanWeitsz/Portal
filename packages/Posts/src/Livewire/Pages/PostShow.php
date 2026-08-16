<?php

namespace Packages\Posts\Livewire\Pages;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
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
    public string $selectedPollOption = '';

    public function mount(CommunityPost $post): void
    {
        $this->authorize('view', $post);
        $this->post = $post;
        $this->selectedPollOption = (string) $post->pollVotes()->where('user_id', auth()->id())->value('option_key');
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

    public function votePoll(): void
    {
        $this->authorize('view', $this->post);
        abort_unless($this->post->type === PostType::Poll, 404);

        $options = collect($this->pollOptions());

        $data = $this->validate([
            'selectedPollOption' => ['required', 'string'],
        ]);

        abort_unless($options->contains('key', $data['selectedPollOption']), 422);

        $this->post->pollVotes()->updateOrCreate(
            ['user_id' => auth()->id()],
            ['option_key' => $data['selectedPollOption']],
        );

        session()->flash('community-status', 'Your poll vote has been saved.');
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
        $this->post->load(['author', 'images', 'comments.author', 'reactions', 'pollVotes.voter']);

        return view('posts::livewire.pages.post-show', [
            'reactionTypes' => ReactionType::cases(),
            'reactionCounts' => $this->post->reactions->groupBy(fn ($reaction) => $reaction->type->value)->map->count(),
            'pollOptions' => $this->pollOptions(),
            'pollResults' => $this->pollResults(),
            'myPollVote' => $this->post->pollVotes->firstWhere('user_id', auth()->id()),
            'canViewNamedPollResults' => $this->canViewNamedPollResults(),
        ]);
    }

    private function pollOptions(): array
    {
        return collect(data_get($this->post->metadata, 'poll.options', []))
            ->values()
            ->map(function ($option, int $index): array {
                if (is_array($option)) {
                    return [
                        'key' => (string) ($option['key'] ?? 'option_'.$index),
                        'label' => (string) ($option['label'] ?? ''),
                    ];
                }

                return [
                    'key' => 'legacy_'.$index,
                    'label' => (string) $option,
                ];
            })
            ->filter(fn (array $option): bool => trim($option['label']) !== '')
            ->values()
            ->all();
    }

    private function pollResults(): array
    {
        $votes = $this->post->pollVotes;
        $total = $votes->count();

        return collect($this->pollOptions())
            ->map(function (array $option) use ($votes, $total): array {
                $optionVotes = $votes->where('option_key', $option['key'])->values();

                return [
                    'key' => $option['key'],
                    'label' => $option['label'],
                    'votes' => $optionVotes->count(),
                    'percentage' => $total === 0 ? 0 : round(($optionVotes->count() / $total) * 100, 1),
                    'voters' => $optionVotes->pluck('voter')->filter()->values(),
                ];
            })
            ->all();
    }

    private function canViewNamedPollResults(): bool
    {
        return ! (bool) data_get($this->post->metadata, 'poll.anonymous', true)
            && ($this->post->user_id === auth()->id() || auth()->user()?->can('posts.approve'));
    }
}
