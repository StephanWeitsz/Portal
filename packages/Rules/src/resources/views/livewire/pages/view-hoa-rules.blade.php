<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">HOA rules</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">View current community rules and download a printable copy.</p>
        </div>

        @can('print', \Packages\Rules\Models\HoaRule::class)
            <a href="{{ route('rules.pdf') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Printable PDF</a>
        @endcan
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(340px,440px)]">
        <div class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700 md:grid-cols-[minmax(0,1fr)_220px]">
                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Search
                    <input wire:model.live.debounce.300ms="search" type="search" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Title, category, or text">
                </label>

                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Category
                    <select wire:model.live="categoryFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="all">All</option>
                        @foreach($categories as $categoryOption)
                            <option value="{{ $categoryOption }}">{{ $categoryOption }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($rules as $rule)
                    <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $rule->title }}</div>
                            <div class="mt-1 flex flex-wrap gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                                <span>{{ $rule->category }}</span>
                                <span>{{ $rule->effective_date?->format('Y-m-d') ?? 'No date' }}</span>
                            </div>
                        </div>

                        <button type="button" wire:click="selectRule({{ $rule->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                    </div>
                @empty
                    <div class="px-5 py-8 text-sm text-zinc-500">No approved rules found.</div>
                @endforelse
            </div>

            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                {{ $rules->links() }}
            </div>
        </div>

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedRule)
                <div class="space-y-5">
                    <div>
                        <p class="text-sm font-medium text-zinc-500">{{ $selectedRule->category }}</p>
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedRule->title }}</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Effective {{ $selectedRule->effective_date?->format('Y-m-d') ?? 'not set' }}</p>
                    </div>

                    <p class="whitespace-pre-line text-sm leading-6 text-zinc-700 dark:text-zinc-200">{{ $selectedRule->description }}</p>
                </div>
            @else
                <div class="text-sm text-zinc-500">Select a rule to view details.</div>
            @endif
        </aside>
    </div>
</div>
