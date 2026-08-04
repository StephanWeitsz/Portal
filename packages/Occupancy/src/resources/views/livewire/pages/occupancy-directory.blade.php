
<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Occupancy') }}</flux:heading>
        <flux:subheading>{{ __('Resident, tenant, and owner occupancy history by property.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    @canany(['occupancy.create', 'occupancy.update'])
        <form wire:submit="save" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg">{{ $editingId ? __('Edit occupancy') : __('Add occupancy') }}</flux:heading>
                @if ($editingId)
                    <button type="button" wire:click="resetForm" class="rounded-md px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</button>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                <label class="block text-sm font-medium">
                    {{ __('Linked user') }}
                    <select wire:model="resident_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                        <option value="">{{ __('No portal account') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} - {{ $user->email }}</option>
                        @endforeach
                    </select>
                    @error('resident_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Occupant name') }}
                    <input wire:model="occupant_name" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                    @error('occupant_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Property') }}
                    <select wire:model="property_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                        <option value="">{{ __('Select property') }}</option>
                        @foreach ($properties as $property)
                            <option value="{{ $property->id }}">{{ $property->property_number }} - {{ $property->street }}</option>
                        @endforeach
                    </select>
                    @error('property_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Status') }}
                    <select wire:model="status" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('status') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Start date') }}
                    <input type="date" wire:model="start_date" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                    @error('start_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('End date') }}
                    <input type="date" wire:model="end_date" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('end_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">
                    {{ __('Email') }}
                    <input type="email" wire:model="occupant_email" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Phone') }}
                    <input wire:model="occupant_phone" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Relationship') }}
                    <input wire:model="occupant_relationship" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_relationship') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="block text-sm font-medium">
                    {{ __('ID number') }}
                    <input wire:model="occupant_id_number" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_id_number') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Notes') }}
                    <input wire:model="occupant_notes" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_notes') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
                {{ $editingId ? __('Update occupancy') : __('Create occupancy') }}
            </button>
        </form>
    @endcanany

    <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Property') }}</th>
                    <th class="px-4 py-3">{{ __('Occupant') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Start') }}</th>
                    <th class="px-4 py-3">{{ __('End') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($occupancies as $occupancy)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $occupancy->property?->property_number }} {{ $occupancy->property?->street ? '- '.$occupancy->property->street : '' }}</td>
                        <td class="px-4 py-3">
                            <div>{{ $occupancy->occupant?->displayName() ?? $occupancy->resident?->name }}</div>
                            @if ($occupancy->occupant?->user)
                                <div class="text-xs text-neutral-500">{{ __('Portal user') }}</div>
                            @else
                                <div class="text-xs text-neutral-500">{{ __('No portal account') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ str($occupancy->status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->start_date?->toFormattedDateString() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->end_date?->toFormattedDateString() ?? __('Current') }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('occupancy.update')
                                <button type="button" wire:click="edit({{ $occupancy->id }})" class="text-sm text-blue-600">{{ __('Edit') }}</button>
                                @if ($occupancy->end_date === null)
                                    <button type="button" wire:click="end({{ $occupancy->id }})" wire:confirm="{{ __('End this occupancy today?') }}" class="ml-3 text-sm text-amber-700">{{ __('End') }}</button>
                                @endif
                            @endcan
                            @can('occupancy.delete')
                                <button type="button" wire:click="delete({{ $occupancy->id }})" wire:confirm="{{ __('Delete this occupancy record?') }}" class="ml-3 text-sm text-red-600">{{ __('Delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No occupancy records yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
