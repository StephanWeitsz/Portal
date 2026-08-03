<div class="mx-auto max-w-6xl space-y-6 p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Community moderation</h1>
            <p class="text-sm text-gray-600">Review pending posts, abuse reports, and featured content.</p>
        </div>
        <select wire:model.live="status" class="rounded-md border-gray-300">
            <option value="all">All statuses</option>
            @foreach ($statuses as $moderationStatus)
                <option value="{{ $moderationStatus->value }}">{{ ucfirst($moderationStatus->value) }}</option>
            @endforeach
        </select>
    </div>

    <textarea wire:model="note" rows="2" class="w-full rounded-md border-gray-300" placeholder="Optional moderation note"></textarea>

    <div class="space-y-4">
        @foreach ($posts as $post)
            <article class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $post->type->label() }}</span>
                            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-800">{{ ucfirst($post->moderation_status->value) }}</span>
                            @if ($post->reports_count > 0)
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800">{{ $post->reports_count }} reports</span>
                            @endif
                        </div>
                        <a href="{{ route('community.posts.show', $post) }}" class="block text-lg font-semibold text-gray-950 hover:underline">{{ $post->title }}</a>
                        <p class="line-clamp-3 text-sm text-gray-700">{{ $post->body }}</p>
                        <p class="text-xs text-gray-500">By {{ $post->author?->name ?? 'Resident' }} · {{ $post->created_at->diffForHumans() }}</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button wire:click="approve({{ $post->id }})" class="rounded-md bg-green-700 px-3 py-1.5 text-sm font-medium text-white">Approve</button>
                        <button wire:click="reject({{ $post->id }})" class="rounded-md bg-red-700 px-3 py-1.5 text-sm font-medium text-white">Reject</button>
                        <button wire:click="hide({{ $post->id }})" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700">Hide</button>
                        <button wire:click="toggleFeatured({{ $post->id }})" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700">{{ $post->featured ? 'Unfeature' : 'Feature' }}</button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{ $posts->links() }}
</div>
