<?php

namespace Packages\Posts\Livewire\Pages;

use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Services\CommunityImageUploadService;
use Packages\Posts\Services\CommunityModerationWorkflow;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class PostForm extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public ?CommunityPost $post = null;
    public string $type = 'marketplace_ad';
    public string $title = '';
    public string $body = '';
    public bool $commentsEnabled = true;
    public array $pollOptions = ['', ''];
    public array $images = [];

    public function mount(?CommunityPost $post = null, ?string $type = null): void
    {
        $this->post = $post;

        if ($post?->exists) {
            $this->authorize('update', $post);
            $this->type = $post->type->value;
            $this->title = $post->title;
            $this->body = (string) $post->body;
            $this->commentsEnabled = $post->comments_enabled;
            $this->pollOptions = data_get($post->metadata, 'poll.options', ['', '']);
            return;
        }

        $this->type = PostType::tryFrom((string) $type)?->value ?? PostType::MarketplaceAd->value;
        $this->authorize('create', CommunityPost::class);
    }

    public function addPollOption(): void
    {
        $this->pollOptions[] = '';
    }

    public function removePollOption(int $index): void
    {
        unset($this->pollOptions[$index]);
        $this->pollOptions = array_values($this->pollOptions);
    }

    public function save(CommunityModerationWorkflow $workflow, CommunityImageUploadService $uploads)
    {
        $this->validate([
            'type' => ['required', new Enum(PostType::class)],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:10000'],
            'commentsEnabled' => ['boolean'],
            'pollOptions' => ['array'],
            'pollOptions.*' => ['nullable', 'string', 'max:120'],
            'images' => ['array', 'max:8'],
            'images.*' => ['image', 'max:4096'],
        ]);

        $type = PostType::from($this->type);
        $this->authorize('createType', [CommunityPost::class, $type]);

        $metadata = [];
        if ($type === PostType::Poll) {
            $metadata['poll'] = ['options' => array_values(array_filter($this->pollOptions, fn ($option) => trim((string) $option) !== ''))];
        }

        $post = $this->post?->exists ? $this->post : new CommunityPost(['user_id' => auth()->id()]);
        $post->fill([
            'type' => $type,
            'title' => $this->title,
            'body' => $this->body,
            'metadata' => $metadata,
            'comments_enabled' => $this->commentsEnabled,
        ]);

        $workflow->prepareForSubmission($post, auth()->user());
        $post->save();
        $uploads->storeImages($post, array_filter($this->images, fn ($image) => $image instanceof TemporaryUploadedFile));

        return redirect()->route('community.posts.show', $post);
    }

    public function render()
    {
        return view('posts::livewire.pages.post-form', ['types' => PostType::cases()]);
    }
}
