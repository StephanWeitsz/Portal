<section class="flex h-full w-full flex-1 flex-col gap-6">
    @if (auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']))
        <livewire:community-import type="households" />
    @endif

    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Households') }}</flux:heading>
        <flux:subheading>{{ __('Maintain household membership, primary contacts, linked properties, and payment status.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
        <div class="flex items-center justify-between gap-3">
            <flux:heading size="lg">{{ $editingId ? __('Edit household') : __('Add household') }}</flux:heading>
            @if ($editingId)
                <button type="button" wire:click="resetForm" class="rounded-md px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</button>
            @endif
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <label class="block text-sm font-medium">
                {{ __('Household name') }}
                <input wire:model="household_name" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                @error('household_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block text-sm font-medium">
                {{ __('Linked property') }}
                <select wire:model="property_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($properties as $property)
                        <option value="{{ $property->id }}">{{ $property->property_number }} - {{ $property->street }}</option>
                    @endforeach
                </select>
                @error('property_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block text-sm font-medium">
                {{ __('Payment status') }}
                <select wire:model="payment_status" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @foreach (['current', 'pending', 'overdue', 'inactive'] as $option)
                        <option value="{{ $option }}">{{ str($option)->headline() }}</option>
                    @endforeach
                </select>
                @error('payment_status') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block text-sm font-medium">
                {{ __('Primary contact') }}
                <select wire:model="primary_contact_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                @error('primary_contact_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div class="text-sm font-semibold">{{ __('Occupants') }}</div>
                <button type="button" wire:click="addOccupant" class="rounded-md border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700">{{ __('Add occupant') }}</button>
            </div>
            <div class="space-y-3">
                @foreach ($occupants as $index => $occupant)
                    <div class="grid gap-3 rounded-md border border-neutral-200 p-3 dark:border-neutral-800 md:grid-cols-2 xl:grid-cols-4">
                        <input type="hidden" wire:model="occupants.{{ $index }}.id">
                        <label class="block text-sm font-medium">
                            {{ __('Linked user') }}
                            <select wire:model="occupants.{{ $index }}.user_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                                <option value="">{{ __('No portal account') }}</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} - {{ $user->email }}</option>
                                @endforeach
                            </select>
                            @error('occupants.'.$index.'.user_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('Name') }}
                            <input wire:model="occupants.{{ $index }}.name" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('Relationship') }}
                            <input wire:model="occupants.{{ $index }}.relationship" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.relationship') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('Email') }}
                            <input type="email" wire:model="occupants.{{ $index }}.email" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('Phone') }}
                            <input wire:model="occupants.{{ $index }}.phone" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('ID number') }}
                            <input wire:model="occupants.{{ $index }}.id_number" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.id_number') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm font-medium">
                            {{ __('Notes') }}
                            <input wire:model="occupants.{{ $index }}.notes" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                            @error('occupants.'.$index.'.notes') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <div class="flex items-end">
                            <button type="button" wire:click="removeOccupant({{ $index }})" class="rounded-md px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950">{{ __('Remove') }}</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
            {{ $editingId ? __('Update household') : __('Create household') }}
        </button>
    </form>

    <div class="overflow-x-auto rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Property') }}</th>
                    <th class="px-4 py-3">{{ __('Payment') }}</th>
                    <th class="px-4 py-3">{{ __('Primary contact') }}</th>
                    <th class="px-4 py-3">{{ __('Occupants') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($households as $household)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $household->household_name }}</td>
                        <td class="px-4 py-3">{{ $household->property?->property_number ?: __('None') }}</td>
                        <td class="px-4 py-3">{{ str($household->payment_status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $household->primaryContact?->name ?? __('None') }}</td>
                        <td class="px-4 py-3">{{ $household->occupants->map(fn ($occupant) => $occupant->displayName())->join(', ') ?: __('None') }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="edit({{ $household->id }})" class="text-sm text-blue-600">{{ __('Edit') }}</button>
                            <button type="button" wire:click="delete({{ $household->id }})" wire:confirm="{{ __('Deactivate this household?') }}" class="ml-3 text-sm text-red-600">{{ __('Deactivate') }}</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No households registered yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
