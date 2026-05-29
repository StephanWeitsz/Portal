
<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Properties') }}</flux:heading>
        <flux:subheading>{{ __('Property register, ownership history, and current residents.') }}</flux:subheading>
    </div>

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
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($properties as $property)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $property->property_number }}</td>
                        <td class="px-4 py-3">{{ $property->street }}</td>
                        <td class="px-4 py-3">{{ $property->section ?? __('Unassigned') }}</td>
                        <td class="px-4 py-3">{{ str($property->status)->headline() }}</td>
                        <td class="px-4 py-3">
                            {{ $property->currentOwnerships->pluck('owner.name')->filter()->join(', ') ?: __('None') }}
                        </td>
                        <td class="px-4 py-3">
                            {{ $property->currentOccupancies->pluck('resident.name')->filter()->join(', ') ?: __('None') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No properties registered yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>