
<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Occupancy') }}</flux:heading>
        <flux:subheading>{{ __('Resident, tenant, and owner occupancy history by property.') }}</flux:subheading>
    </div>

    <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Property') }}</th>
                    <th class="px-4 py-3">{{ __('Resident') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Start') }}</th>
                    <th class="px-4 py-3">{{ __('End') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($occupancies as $occupancy)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $occupancy->property?->property_number }}</td>
                        <td class="px-4 py-3">{{ $occupancy->resident?->name }}</td>
                        <td class="px-4 py-3">{{ str($occupancy->status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->start_date?->toFormattedDateString() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->end_date?->toFormattedDateString() ?? __('Current') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-neutral-500">{{ __('No occupancy records yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
