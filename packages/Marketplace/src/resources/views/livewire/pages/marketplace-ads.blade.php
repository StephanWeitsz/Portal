<div class="mx-auto max-w-6xl space-y-6 p-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Marketplace</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Browse resident ads and select items you are interested in.</p>
        </div>

        <a href="{{ route('community.posts.create', ['type' => 'marketplace_ad']) }}" class="inline-flex rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">New ad</a>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    <input wire:model.live.debounce.300ms="search" type="search" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Search ads">

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($ads as $ad)
            <article class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                @if($ad->images->first())
                    <img src="{{ $ad->images->first()->url() }}" alt="" class="aspect-video w-full rounded-md object-cover">
                @endif

                <div>
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $ad->title }}</h2>
                    <p class="mt-1 line-clamp-3 text-sm text-zinc-600 dark:text-zinc-300">{{ $ad->body }}</p>
                    <p class="mt-2 text-xs text-zinc-500">By {{ $ad->author?->name ?? 'Resident' }}{{ $ad->expires_at ? ' · Expires '.$ad->expires_at->format('Y-m-d') : '' }}</p>
                </div>

                @if(in_array($ad->id, $selectedAdIds, true))
                    <button type="button" wire:click="removeSelection({{ $ad->id }})" class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Selected</button>
                @else
                    @if($selectedAdId === $ad->id)
                        <form wire:submit="selectAd({{ $ad->id }})" class="space-y-3">
                            <textarea wire:model="selectionNote" rows="2" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Optional note"></textarea>
                            @error('selectionNote') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            <button type="submit" class="w-full rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Confirm selection</button>
                        </form>
                    @else
                        <button type="button" wire:click="$set('selectedAdId', {{ $ad->id }})" class="w-full rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Select ad</button>
                    @endif
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-500 md:col-span-2 xl:col-span-3 dark:border-zinc-700">
                No active marketplace ads found.
            </div>
        @endforelse
    </div>

    {{ $ads->links() }}
</div>
