<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Committee') }}</flux:heading>
        <flux:subheading>{{ __('Portfolio assignments for committee members.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    @canany(['committee.create', 'committee.update'])
        <form wire:submit="save" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg">{{ $editingId ? __('Edit assignment') : __('Assign portfolio') }}</flux:heading>
                @if ($editingId)
                    <button type="button" wire:click="resetForm" class="rounded-md px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</button>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <label class="block text-sm font-medium">
                    {{ __('Committee member') }}
                    <select wire:model="user_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required @disabled($editingId)>
                        <option value="">{{ __('Select member') }}</option>
                        @foreach ($committeeUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} - {{ $user->email }}</option>
                        @endforeach
                    </select>
                    @error('user_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Portfolio') }}
                    <select wire:model="portfolio" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                        @foreach ($portfolioOptions as $value => $label)
                            <option value="{{ $value }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('portfolio') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Notes') }}
                    <input wire:model="notes" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('notes') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
                {{ $editingId ? __('Update assignment') : __('Assign portfolio') }}
            </button>
        </form>
    @endcanany

    <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Portfolio') }}</th>
                    <th class="px-4 py-3">{{ __('Member') }}</th>
                    <th class="px-4 py-3">{{ __('Assigned') }}</th>
                    <th class="px-4 py-3">{{ __('Notes') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($profiles as $profile)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $portfolioOptions[$profile->portfolio] ?? str($profile->portfolio)->headline() }}</td>
                        <td class="px-4 py-3">
                            <div>{{ $profile->user?->name }}</div>
                            <div class="text-xs text-neutral-500">{{ $profile->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $profile->assigned_at?->toFormattedDateString() ?? __('Not recorded') }}</div>
                            @if ($profile->assignedBy)
                                <div class="text-xs text-neutral-500">{{ __('by :name', ['name' => $profile->assignedBy->name]) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300">{{ $profile->notes ?: __('-') }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('committee.update')
                                <button type="button" wire:click="edit({{ $profile->id }})" class="text-sm text-blue-600">{{ __('Edit') }}</button>
                            @endcan
                            @can('committee.delete')
                                <button type="button" wire:click="remove({{ $profile->id }})" wire:confirm="{{ __('Remove this committee assignment?') }}" class="ml-3 text-sm text-red-600">{{ __('Remove') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-neutral-500">{{ __('No committee assignments yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
