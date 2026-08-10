<?php

namespace Packages\Posts\Livewire\Pages;

use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class PostIndex extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $type = '';
    public string $search = '';

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $postId): void
    {
        $post = CommunityPost::query()->findOrFail($postId);
        $this->authorize('delete', $post);
        $post->delete();
    }

    public function toggleFeatured(int $postId): void
    {
        $post = CommunityPost::query()->findOrFail($postId);
        $this->authorize('feature', $post);
        $post->forceFill(['featured' => ! $post->featured])->save();
    }

    public function render()
    {
        $types = [PostType::General, PostType::Notice, PostType::Poll];

        return view('posts::livewire.pages.post-index', [
            'types' => $types,
            'posts' => CommunityPost::query()
                ->with(['author', 'images'])
                ->withCount(['comments', 'reactions', 'reports'])
                ->visible()
                ->whereIn('type', array_map(fn (PostType $type) => $type->value, $types))
                ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
                ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query->where('title', 'like', '%'.$this->search.'%')->orWhere('body', 'like', '%'.$this->search.'%')))
                ->orderByDesc('featured')
                ->latest('published_at')
                ->paginate(10),
        ]);
    }
}
