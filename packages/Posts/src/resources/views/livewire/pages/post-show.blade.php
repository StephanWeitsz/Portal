<div class="mx-auto max-w-4xl space-y-6 p-6">
    @if (session('community-status'))
        <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('community-status') }}</div>
    @endif

    <article class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="space-y-2">
            <div class="flex flex-wrap gap-2">
                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $post->type->label() }}</span>
                @if ($post->featured)
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">Featured</span>
                @endif
            </div>
            <h1 class="text-2xl font-semibold text-gray-950">{{ $post->title }}</h1>
            <p class="text-sm text-gray-500">By {{ $post->author?->name ?? 'Resident' }} · {{ optional($post->published_at)->diffForHumans() }}</p>
        </div>

        @if ($post->images->isNotEmpty())
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($post->images as $image)
                    <img src="{{ $image->url() }}" alt="" class="aspect-video w-full rounded-md object-cover">
                @endforeach
            </div>
        @endif

        <div class="prose max-w-none text-gray-800">{!! nl2br(e($post->body)) !!}</div>

        @if ($post->type->value === 'poll')
            <div class="rounded-lg border border-gray-200 p-4">
                <h2 class="mb-3 text-sm font-medium text-gray-800">Poll</h2>
                <div class="space-y-2">
                    @foreach (data_get($post->metadata, 'poll.options', []) as $option)
                        <div class="rounded-md bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ $option }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-4">
            @foreach ($reactionTypes as $reactionType)
                <button wire:click="react('{{ $reactionType->value }}')" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700">
                    {{ ucfirst($reactionType->value) }} {{ $reactionCounts[$reactionType->value] ?? 0 }}
                </button>
            @endforeach
            <button wire:click="removeReaction" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700">Clear</button>
        </div>
    </article>

    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-gray-900">Comments</h2>
        @if ($post->comments_enabled)
            <form wire:submit="addComment" class="space-y-2">
                <textarea wire:model="comment" rows="3" class="w-full rounded-md border-gray-300" placeholder="Add a comment"></textarea>
                @error('comment') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white">Comment</button>
            </form>
        @endif

        <div class="space-y-3">
            @foreach ($post->comments as $comment)
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $comment->author?->name ?? 'Resident' }}</p>
                            <p class="mt-1 text-sm text-gray-700">{{ $comment->body }}</p>
                        </div>
                        @can('delete', $comment)
                            <button wire:click="deleteComment({{ $comment->id }})" class="text-sm text-red-700">Delete</button>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @can('report', $post)
        <section class="space-y-3 rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="text-lg font-semibold text-gray-900">Report abuse</h2>
            <select wire:model="reportReason" class="w-full rounded-md border-gray-300">
                <option value="spam">Spam</option>
                <option value="abuse">Abuse or harassment</option>
                <option value="misleading">Misleading content</option>
                <option value="prohibited">Prohibited listing</option>
            </select>
            <textarea wire:model="reportDetails" rows="3" class="w-full rounded-md border-gray-300" placeholder="Optional details"></textarea>
            <button wire:click="report" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700">Submit report</button>
        </section>
    @endcan
</div>
