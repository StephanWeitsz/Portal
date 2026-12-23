<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">HOA rules</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Admin setup for categories, rule content, status, and version history.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('create', \Packages\Rules\Models\HoaRule::class)
                <button type="button" wire:click="create" class="rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">New rule</button>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    @if (auth()->user()->can('rules.create') && auth()->user()->can('rules.update') && auth()->user()->can('rules.approve'))
        <livewire:community-import type="rules" />
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(340px,440px)]">
        <div class="space-y-6">
            @if($showForm)
                <form wire:submit="save" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingRuleId ? 'Edit rule' : 'New rule' }}</h2>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Category
                            <input wire:model="category" type="text" list="rule-categories" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <datalist id="rule-categories">
                                @foreach($categories as $categoryOption)
                                    <option value="{{ $categoryOption }}"></option>
                                @endforeach
                            </datalist>
                            @error('category') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Effective date
                            <input wire:model="effectiveDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('effectiveDate') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Title
                        <input wire:model="title" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Description
                        <textarea wire:model="description" rows="5" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                        @error('description') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Save rule</button>
                        <button type="button" wire:click="cancel" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Cancel</button>
                    </div>
                </form>
            @endif

            <div class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="grid gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700 md:grid-cols-[minmax(0,1fr)_180px_160px]">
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

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Status
                        <select wire:model.live="statusFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="all">All</option>
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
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

                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $rule->statusLabel() }}</span>
                                <button type="button" wire:click="selectRule({{ $rule->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">No rules found.</div>
                    @endforelse
                </div>

                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    {{ $rules->links() }}
                </div>
            </div>
        </div>

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedRule)
                <div class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-zinc-500">{{ $selectedRule->category }}</p>
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedRule->title }}</h2>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Effective {{ $selectedRule->effective_date?->format('Y-m-d') ?? 'not set' }}</p>
                        </div>
                        <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $selectedRule->statusLabel() }}</span>
                    </div>

                    <p class="whitespace-pre-line text-sm leading-6 text-zinc-700 dark:text-zinc-200">{{ $selectedRule->description }}</p>

                    <div class="flex flex-wrap gap-2">
                        @can('update', $selectedRule)
                            <button type="button" wire:click="edit({{ $selectedRule->id }})" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Edit</button>
                        @endcan
                        @can('approve', $selectedRule)
                            @if($selectedRule->status !== \Packages\Rules\Models\HoaRule::STATUS_APPROVED)
                                <button type="button" wire:click="approve({{ $selectedRule->id }})" class="rounded-md border border-green-300 px-3 py-2 text-sm font-medium text-green-700 hover:bg-green-50 dark:border-green-900 dark:text-green-300 dark:hover:bg-green-950">Approve</button>
                            @endif
                            @if($selectedRule->status !== \Packages\Rules\Models\HoaRule::STATUS_DISCARD)
                                <button type="button" wire:click="discard({{ $selectedRule->id }})" wire:confirm="Discard this rule?" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-900 dark:text-amber-300 dark:hover:bg-amber-950">Discard</button>
                            @endif
                        @endcan
                        @can('delete', $selectedRule)
                            <button type="button" wire:click="delete({{ $selectedRule->id }})" wire:confirm="Delete this rule?" class="rounded-md border border-red-300 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">Delete</button>
                        @endcan
                    </div>

                    <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Version history</h3>
                        <div class="mt-3 space-y-3">
                            @forelse($selectedRule->versions as $version)
                                <div class="rounded-md bg-zinc-50 p-3 text-sm dark:bg-zinc-950">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Version {{ $version->version }}</span>
                                        <span class="text-xs text-zinc-500">{{ $version->created_at?->format('Y-m-d H:i') }}</span>
                                    </div>
                                    <div class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $version->status }} - {{ $version->changedBy?->name ?? 'System' }}</div>
                                </div>
                            @empty
                                <p class="text-sm text-zinc-500">No versions have been recorded yet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                <div class="text-sm text-zinc-500">Select a rule to view details and history.</div>
            @endif
        </aside>
    </div>
</div>
