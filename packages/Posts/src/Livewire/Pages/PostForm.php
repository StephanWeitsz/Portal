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
    public bool $pollAnonymous = true;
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
            $this->pollOptions = collect(data_get($post->metadata, 'poll.options', ['', '']))
                ->map(fn ($option) => is_array($option) ? ($option['label'] ?? '') : $option)
                ->all();
            $this->pollAnonymous = (bool) data_get($post->metadata, 'poll.anonymous', true);
            return;
        }

        $this->type = PostType::tryFrom((string) $type)?->value ?? PostType::General->value;
        $this->authorize('create', CommunityPost::class);

        $selectedType = PostType::from($this->type);
        if ($selectedType === PostType::MarketplaceAd) {
            $this->authorize('createType', [CommunityPost::class, $selectedType]);
        } elseif (! auth()->user()?->can('createType', [CommunityPost::class, $selectedType])) {
            $this->type = PostType::General->value;
        }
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
            'pollAnonymous' => ['boolean'],
            'images' => ['array', 'max:8'],
            'images.*' => ['image', 'max:4096'],
        ]);

        $type = PostType::from($this->type);
        $this->authorize('createType', [CommunityPost::class, $type]);

        $metadata = [];
        if ($type === PostType::Poll) {
            $options = array_values(array_filter($this->pollOptions, fn ($option) => trim((string) $option) !== ''));
            $metadata['poll'] = [
                'anonymous' => $this->pollAnonymous,
                'options' => array_map(
                    fn (string $option, int $index): array => [
                        'key' => 'option_'.$index.'_'.substr(sha1($option), 0, 10),
                        'label' => trim($option),
                    ],
                    $options,
                    array_keys($options),
                ),
            ];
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

        if ($type === PostType::MarketplaceAd) {
            return redirect()
                ->route('marketplace.index')
                ->with('status', 'Your marketplace ad is now live.');
        }

        return redirect()->route('community.posts.show', $post);
    }

    public function render()
    {
        $types = $this->type === PostType::MarketplaceAd->value
            ? [PostType::MarketplaceAd]
            : array_values(array_filter(
                [PostType::General, PostType::Notice, PostType::Poll],
                fn (PostType $type): bool => auth()->user()?->can('createType', [CommunityPost::class, $type]) ?? false,
            ));

        return view('posts::livewire.pages.post-form', ['types' => $types]);
    }
}
