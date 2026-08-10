<?php

namespace Packages\Posts\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;

class NoticeController extends Controller
{
    public function index(): View
    {
        $posts = CommunityPost::query()
            ->with(['author', 'images'])
            ->withCount(['comments', 'reactions'])
            ->public()
            ->where('moderation_status', ModerationStatus::Approved)
            ->whereIn('type', [
                PostType::Notice,
                PostType::Announcement,
                PostType::Alert,
            ])
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('featured')
            ->latest('published_at')
            ->latest()
            ->paginate(10);

        return view('posts::portal.notices', compact('posts'));
    }
}
