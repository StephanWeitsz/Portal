<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Marketplace</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Browse resident ads and send an interest note to the seller.</p>
        </div>

        <a href="{{ route('community.posts.create', ['type' => 'marketplace_ad']) }}" class="inline-flex w-fit rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">New ad</a>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    <input wire:model.live.debounce.300ms="search" type="search" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Search ads">

    <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div>
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">My ads</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Ads you submitted. Pending ads appear here until Communications approves them.</p>
        </div>

        <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse($myAds as $ad)
                <div class="flex flex-col gap-3 py-3 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <a href="{{ route('community.posts.show', $ad) }}" class="font-medium text-zinc-950 hover:underline dark:text-white">{{ $ad->title }}</a>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $ad->created_at->diffForHumans() }}{{ $ad->expires_at ? ' · Expires '.$ad->expires_at->format('Y-m-d') : '' }}</p>
                        @if($ad->marketplaceSelections->isNotEmpty())
                            <div class="mt-2 rounded-md bg-zinc-50 px-3 py-2 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <div class="font-medium text-zinc-800 dark:text-zinc-100">{{ $ad->marketplaceSelections->count() }} interested resident(s)</div>
                                @foreach($ad->marketplaceSelections as $selection)
                                    <div class="mt-1">{{ $selection->user?->name ?? 'Resident' }}{{ $selection->note ? ': '.$selection->note : '' }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <span @class([
                        'inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-medium',
                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' => $ad->moderation_status->value === 'approved',
                        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200' => $ad->moderation_status->value === 'pending',
                        'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200' => $ad->moderation_status->value === 'rejected',
                        'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' => ! in_array($ad->moderation_status->value, ['approved', 'pending', 'rejected'], true),
                    ])>
                        {{ ucfirst($ad->moderation_status->value) }}
                    </span>
                </div>
            @empty
                <p class="py-3 text-sm text-zinc-500">You have not submitted any marketplace ads yet.</p>
            @endforelse
        </div>

        {{ $myAds->links() }}
    </section>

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
                    <button type="button" wire:click="removeSelection({{ $ad->id }})" class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Interest sent</button>
                @else
                    @if($selectedAdId === $ad->id)
                        <form wire:submit="selectAd({{ $ad->id }})" class="space-y-3">
                            <textarea wire:model="selectionNote" rows="2" class="w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Message to the seller"></textarea>
                            @error('selectionNote') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            <button type="submit" class="w-full rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Send interest</button>
                        </form>
                    @else
                        <button type="button" wire:click="$set('selectedAdId', {{ $ad->id }})" class="w-full rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">I'm interested</button>
                    @endif
                @endif
                @if(($ad->user_id === auth()->id() || auth()->user()?->can('marketplace.update')) && $ad->marketplaceSelections->isNotEmpty())
                    <div class="rounded-md border border-zinc-200 px-3 py-2 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <div class="font-medium text-zinc-800 dark:text-zinc-100">Interest notes</div>
                        @foreach($ad->marketplaceSelections as $selection)
                            <div class="mt-1">{{ $selection->user?->name ?? 'Resident' }}{{ $selection->note ? ': '.$selection->note : ' sent interest.' }}</div>
                        @endforeach
                    </div>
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
