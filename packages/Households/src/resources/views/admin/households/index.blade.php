<x-layouts::app :title="__('Households')">
    @php($heading = __('Households'))
    @php($subheading = __('Household profiles linked to properties and members.'))
    @php($actionHref = route('admin.households.create'))
    @php($actionLabel = __('Add household'))
    @include('admin.partials.header')

    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Household</th><th class="p-3">Property</th><th class="p-3">Primary contact</th><th class="p-3">Members</th><th class="p-3">Payment</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($households as $household)
                    <tr>
                        <td class="p-3 font-medium">{{ $household->household_name }}</td>
                        <td class="p-3">{{ $household->property?->property_number ?: '-' }} {{ $household->property?->street ?: '' }}</td>
                        <td class="p-3">{{ $household->primaryContact?->name ?: '-' }}</td>
                        <td class="p-3">{{ $household->users->count() }}</td>
                        <td class="p-3">{{ $household->payment_status }}</td>
                        <td class="p-3 text-right">
                            <a class="text-blue-600" href="{{ route('admin.households.edit', $household) }}">Edit</a>
                        </td>
                    </tr>    
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-zinc-500">No households yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $households->links() }}</div>
</x-layouts::app>
