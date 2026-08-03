<?php

namespace Packages\Posts\Http\Controllers\Admin;

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use App\Http\Controllers\Controller;
use Packages\Posts\Models\CommunityPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(string $section): View
    {
        return view('posts::admin.content.index', [
            'section' => $section,
            'title' => $this->sectionTitle($section),
            'posts' => $this->query($section)->with('author')->latest()->paginate(20),
        ]);
    }

    public function create(string $section): View
    {
        return $this->form($section, new CommunityPost());
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        $data = $this->validated($request, $section);
        $data['user_id'] = auth()->id();
        $data['moderated_by'] = auth()->id();
        $data['moderated_at'] = now();
        $data['published_at'] = $data['published_at'] ?: now();
        CommunityPost::create($data);
        return redirect()->route("admin.$section.index")->with('status', $this->sectionTitle($section).' created.');
    }

    public function edit(string $section, CommunityPost $post): View
    {
        return $this->form($section, $post);
    }

    public function update(Request $request, string $section, CommunityPost $post): RedirectResponse
    {
        $data = $this->validated($request, $section);
        if ($data['moderation_status'] === ModerationStatus::Approved->value && ! $post->published_at && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $data['moderated_by'] = auth()->id();
        $data['moderated_at'] = now();
        $post->update($data);
        return redirect()->route("admin.$section.index")->with('status', $this->sectionTitle($section).' updated.');
    }

    public function destroy(string $section, CommunityPost $post): RedirectResponse
    {
        $post->delete();
        return redirect()->route("admin.$section.index")->with('status', $this->sectionTitle($section).' deleted.');
    }

    private function form(string $section, CommunityPost $post): View
    {
        return view('posts::admin.content.form', [
            'section' => $section,
            'title' => $this->sectionTitle($section),
            'post' => $post,
            'types' => $this->types($section),
            'statuses' => ModerationStatus::cases(),
        ]);
    }

    private function query(string $section)
    {
        return CommunityPost::query()->whereIn('type', array_map(fn ($type) => $type->value, $this->types($section)));
    }

    private function types(string $section): array
    {
        return $section === 'communications'
            ? [PostType::Announcement, PostType::Alert]
            : [PostType::Notice, PostType::Event, PostType::MarketplaceAd];
    }

    private function sectionTitle(string $section): string
    {
        return $section === 'communications' ? 'Communication' : 'Posts';
    }

    private function validated(Request $request, string $section): array
    {
        $typeValues = collect($this->types($section))->map->value->all();
        $statusValues = collect(ModerationStatus::cases())->map->value->all();

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', $typeValues)],
            'visibility' => ['required', 'in:public,members,committee'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'moderation_status' => ['required', 'in:'.implode(',', $statusValues)],
            'featured' => ['nullable', 'boolean'],
            'comments_enabled' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $data['featured'] = $request->boolean('featured');
        $data['comments_enabled'] = $request->boolean('comments_enabled');

        return $data;
    }
}
