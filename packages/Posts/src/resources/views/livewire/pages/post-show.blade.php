<div class="space-y-6">
    @php
        $isMarketplaceAd = $post->type->value === 'marketplace_ad';
        $backRoute = $isMarketplaceAd ? route('marketplace.index') : route('community.posts.index');
    @endphp

    @if (session('community-status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('community-status') }}
        </div>
    @endif

    <article class="max-w-5xl space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="space-y-2">
            <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $post->type->label() }}</span>
                        @if ($post->featured)
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200">Featured</span>
                        @endif
                    </div>
                    <h1 class="text-2xl font-semibold text-zinc-950 dark:text-white">{{ $post->title }}</h1>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">By {{ $post->author?->name ?? 'Resident' }}{{ $post->published_at ? ' · '.$post->published_at->diffForHumans() : '' }}</p>
                </div>

                <a href="{{ $backRoute }}" class="inline-flex w-fit rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                    {{ $isMarketplaceAd ? 'Back to marketplace' : 'Back to community' }}
                </a>
            </div>
        </div>

        @if ($post->images->isNotEmpty())
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($post->images as $image)
                    <img src="{{ $image->url() }}" alt="" class="aspect-video w-full rounded-md object-cover">
                @endforeach
            </div>
        @endif

        <div class="prose max-w-none text-zinc-800 dark:prose-invert dark:text-zinc-200">{!! nl2br(e($post->body)) !!}</div>

        @if ($post->type->value === 'poll')
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="mb-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">Poll</h2>
                <form wire:submit="votePoll" class="space-y-3">
                    @foreach ($pollOptions as $option)
                        <label class="flex items-center gap-2 rounded-md bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                            <input wire:model="selectedPollOption" type="radio" value="{{ $option['key'] }}" class="border-zinc-300 dark:border-zinc-700" @checked($myPollVote?->option_key === $option['key'])>
                            {{ $option['label'] }}
                        </label>
                    @endforeach
                    @error('selectedPollOption') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                        {{ $myPollVote ? 'Update vote' : 'Submit vote' }}
                    </button>
                </form>

                <div class="mt-5 space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Results · {{ $post->pollVotes->count() }} total vote(s)</div>
                    @foreach($pollResults as $result)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $result['label'] }}</span>
                                <span class="text-zinc-500">{{ $result['votes'] }} · {{ $result['percentage'] }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full bg-zinc-900 dark:bg-zinc-100" style="width: {{ $result['percentage'] }}%"></div>
                            </div>
                            @if($canViewNamedPollResults && $result['voters']->isNotEmpty())
                                <div class="text-xs text-zinc-500">Voters: {{ $result['voters']->pluck('name')->join(', ') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            @foreach ($reactionTypes as $reactionType)
                <button wire:click="react('{{ $reactionType->value }}')" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                    {{ ucfirst($reactionType->value) }} {{ $reactionCounts[$reactionType->value] ?? 0 }}
                </button>
            @endforeach
            <button wire:click="removeReaction" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Clear</button>
        </div>
    </article>

    <section class="max-w-5xl space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Comments</h2>
        @if ($post->comments_enabled)
            <form wire:submit="addComment" class="space-y-2">
                <textarea wire:model="comment" rows="3" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Add a comment"></textarea>
                @error('comment') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">Comment</button>
            </form>
        @endif

        <div class="space-y-3">
            @foreach ($post->comments as $comment)
                <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-950">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $comment->author?->name ?? 'Resident' }}</p>
                            <p class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">{{ $comment->body }}</p>
                        </div>
                        @can('delete', $comment)
                            <button wire:click="deleteComment({{ $comment->id }})" class="text-sm font-medium text-red-700 dark:text-red-400">Delete</button>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @can('report', $post)
        <section class="max-w-5xl space-y-3 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Report abuse</h2>
            <select wire:model="reportReason" class="w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                <option value="spam">Spam</option>
                <option value="abuse">Abuse or harassment</option>
                <option value="misleading">Misleading content</option>
                <option value="prohibited">Prohibited listing</option>
            </select>
            <textarea wire:model="reportDetails" rows="3" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Optional details"></textarea>
            <button wire:click="report" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Submit report</button>
        </section>
    @endcan
</div>
