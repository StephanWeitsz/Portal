<section class="flex h-full w-full flex-1 flex-col gap-6">
    @if (auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']))
        <livewire:community-import type="properties" />
    @endif

    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Properties') }}</flux:heading>
        <flux:subheading>{{ __('Maintain the property register, ownership history, and current residents.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    @canany(['properties.create', 'properties.update'])
        <form wire:submit="save" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg">{{ $editingId ? __('Edit property') : __('Add property') }}</flux:heading>
                @if ($editingId)
                    <button type="button" wire:click="resetForm" class="rounded-md px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</button>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <label class="block text-sm font-medium">
                    {{ __('Property number') }}
                    <input wire:model="property_number" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                    @error('property_number') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">
                    {{ __('Street') }}
                    <input wire:model="street" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                    @error('street') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">
                    {{ __('Section') }}
                    <input wire:model="section" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('section') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">
                    {{ __('Status') }}
                    <select wire:model="status" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                        @foreach (['active', 'occupied', 'owned', 'vacant', 'inactive'] as $option)
                            <option value="{{ $option }}">{{ str($option)->headline() }}</option>
                        @endforeach
                    </select>
                    @error('status') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
                {{ $editingId ? __('Update property') : __('Create property') }}
            </button>
        </form>
    @endcanany

    <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Number') }}</th>
                    <th class="px-4 py-3">{{ __('Street') }}</th>
                    <th class="px-4 py-3">{{ __('Section') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Owners') }}</th>
                    <th class="px-4 py-3">{{ __('Residents') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($properties as $property)
                    <tr @class(['bg-blue-50/60 dark:bg-blue-950/20' => $linkedPropertyIds->contains($property->id)])>
                        <td class="px-4 py-3 font-medium">
                            {{ $property->property_number }}
                            @if ($linkedPropertyIds->contains($property->id))
                                <span class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900 dark:text-blue-100">{{ __('Your property') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $property->street }}</td>
                        <td class="px-4 py-3">{{ $property->section ?? __('Unassigned') }}</td>
                        <td class="px-4 py-3">{{ str($property->status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $property->currentOwnerships->pluck('owner.name')->filter()->join(', ') ?: __('None') }}</td>
                        <td class="px-4 py-3">{{ $property->currentOccupancies->pluck('resident.name')->filter()->join(', ') ?: __('None') }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('properties.update')
                                <button type="button" wire:click="edit({{ $property->id }})" class="text-sm text-blue-600">{{ __('Edit') }}</button>
                            @endcan
                            @can('properties.delete')
                                <button type="button" wire:click="delete({{ $property->id }})" wire:confirm="{{ __('Deactivate this property?') }}" class="ml-3 text-sm text-red-600">{{ __('Deactivate') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-neutral-500">{{ __('No properties registered yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
