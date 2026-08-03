<div class="mx-auto max-w-5xl space-y-6 p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Community</h1>
            <p class="text-sm text-gray-600">Posts, alerts, events, marketplace listings, and notices.</p>
        </div>

        <a href="{{ route('community.posts.create', ['type' => 'marketplace_ad']) }}" class="inline-flex items-center justify-center rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white">
            New post
        </a>
    </div>

    <div class="grid gap-3 sm:grid-cols-[1fr_220px]">
        <input wire:model.live.debounce.300ms="search" type="search" class="rounded-md border-gray-300" placeholder="Search community posts">
        <select wire:model.live="type" class="rounded-md border-gray-300">
            <option value="">All types</option>
            @foreach ($types as $postType)
                <option value="{{ $postType->value }}">{{ $postType->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="space-y-4">
        @forelse ($posts as $post)
            <article class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $post->type->label() }}</span>
                            @if ($post->featured)
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">Featured</span>
                            @endif
                            @if ($post->expires_at)
                                <span class="text-xs text-gray-500">Expires {{ $post->expires_at->diffForHumans() }}</span>
                            @endif
                        </div>
                        <a href="{{ route('community.posts.show', $post) }}" class="block text-lg font-semibold text-gray-950 hover:underline">{{ $post->title }}</a>
                        <p class="line-clamp-3 text-sm text-gray-700">{{ $post->body }}</p>
                        <p class="text-xs text-gray-500">
                            By {{ $post->author?->name ?? 'Resident' }} · {{ $post->comments_count }} comments · {{ $post->reactions_count }} reactions
                        </p>
                    </div>

                    @can('delete', $post)
                        <div class="flex shrink-0 gap-2">
                            <a href="{{ route('community.posts.edit', $post) }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700">Edit</a>
                            <button wire:click="delete({{ $post->id }})" wire:confirm="Delete this post?" class="rounded-md border border-red-300 px-3 py-1.5 text-sm text-red-700">Delete</button>
                        </div>
                    @endcan
                </div>

                @if ($post->images->isNotEmpty())
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($post->images->take(4) as $image)
                            <img src="{{ $image->url() }}" alt="" class="aspect-video w-full rounded-md object-cover">
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center text-sm text-gray-600">No community posts found.</div>
        @endforelse
    </div>

    {{ $posts->links() }}
</div>
