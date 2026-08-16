<div class="space-y-6">
    @php
        $isMarketplaceAd = $type === 'marketplace_ad';
        $pageTitle = $post?->exists
            ? ($isMarketplaceAd ? 'Edit ad' : 'Edit post')
            : ($isMarketplaceAd ? 'New ad' : 'New post');
        $backRoute = $isMarketplaceAd ? route('marketplace.index') : route('community.posts.index');
    @endphp

    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ $pageTitle }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                {{ $isMarketplaceAd ? 'Marketplace ads are sent to moderation and expire after seven days.' : 'Create resident posts, notices, polls, and community updates.' }}
            </p>
        </div>

        <a href="{{ $backRoute }}" class="inline-flex w-fit rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
            {{ $isMarketplaceAd ? 'Back to marketplace' : 'Back to community' }}
        </a>
    </div>

    <form wire:submit="save" class="max-w-4xl space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div>
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $isMarketplaceAd ? 'Ad details' : 'Post details' }}</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Add a clear title, description, and optional photos for moderation.</p>
        </div>

        @if ($isMarketplaceAd)
            <input type="hidden" wire:model="type">
        @else
            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Type
                <select wire:model.live="type" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @foreach ($types as $postType)
                        <option value="{{ $postType->value }}">{{ $postType->label() }}</option>
                    @endforeach
                </select>
                @error('type') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
        @endif

        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
            Title
            <input wire:model="title" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="160">
            @error('title') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
            Details
            <textarea wire:model="body" rows="7" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
            @error('body') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </label>

        @if ($type === 'poll')
            <div class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Poll options</h2>
                    <button type="button" wire:click="addPollOption" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Add option</button>
                </div>
                @foreach ($pollOptions as $index => $option)
                    <div class="flex gap-2">
                        <input wire:model="pollOptions.{{ $index }}" type="text" class="min-w-0 flex-1 rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <button type="button" wire:click="removePollOption({{ $index }})" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Remove</button>
                    </div>
                @endforeach
                <label class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                    <input wire:model="pollAnonymous" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
                    Hide voter names in results
                </label>
            </div>
        @endif

        @if ($type === 'marketplace_ad')
            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Images
                <input wire:model="images" type="file" multiple accept="image/*" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                <span class="mt-1 block text-xs text-zinc-500">Up to 8 photos, 4 MB each.</span>
                @error('images') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                @error('images.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
        @endif

        <label class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">
            <input wire:model="commentsEnabled" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
            Allow comments
        </label>

        <div class="flex flex-wrap items-center gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-700">
            <button type="submit" class="inline-flex items-center rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                Save
            </button>
            <a href="{{ $backRoute }}" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                Cancel
            </a>
        </div>
    </form>
</div>
