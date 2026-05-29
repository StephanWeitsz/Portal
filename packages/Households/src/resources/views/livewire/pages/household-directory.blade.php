
<section class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Households') }}</flux:heading>
        <flux:subheading>{{ __('Household membership, primary contacts, and payment status.') }}</flux:subheading>
    </div>

    <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Payment') }}</th>
                    <th class="px-4 py-3">{{ __('Primary contact') }}</th>
                    <th class="px-4 py-3">{{ __('Members') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @forelse ($households as $household)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $household->household_name }}</td>
                        <td class="px-4 py-3">{{ str($household->payment_status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $household->primaryContact?->name ?? __('None') }}</td>
                        <td class="px-4 py-3">{{ $household->users->pluck('name')->join(', ') ?: __('None') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-neutral-500">{{ __('No households registered yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
