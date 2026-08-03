<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Notification Preferences') }}</flux:heading>
        <flux:subheading>{{ __('Choose which channels are used for each resident notification category.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-950 dark:text-neutral-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('Category') }}</th>
                        @foreach ($channels as $channel)
                            <th class="px-4 py-3">{{ str($channel)->headline() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                    @foreach ($categories as $category)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ str($category)->headline() }}</td>
                            @foreach ($channels as $channel)
                                <td class="px-4 py-3">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" wire:model="preferences.{{ $category }}.{{ $channel }}" class="rounded border-neutral-300">
                                        <span class="sr-only">{{ str($category)->headline() }} {{ str($channel)->headline() }}</span>
                                    </label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
            {{ __('Save preferences') }}
        </button>
    </form>
</section>
