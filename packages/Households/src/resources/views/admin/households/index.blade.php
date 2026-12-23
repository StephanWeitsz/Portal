<x-layouts::app :title="__('Households')">
    @php($heading = __('Households'))
    @php($subheading = __('Households linked to properties and occupants.'))
    @php($actionHref = route('admin.households.create'))
    @php($actionLabel = __('Add household'))
    @include('admin.partials.header')

    <div class="mb-4">
        <livewire:community-import type="households" />
    </div>

    <form method="GET" action="{{ route('admin.households.index') }}" class="mb-4 flex flex-col gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 md:flex-row md:items-end">
        <label class="flex-1 text-sm font-medium text-zinc-700 dark:text-zinc-200">
            Search households
            <input name="search" value="{{ $search }}" type="search" placeholder="Household, property, contact, occupant, or status" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.households.index') }}" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Clear</a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Household</th><th class="p-3">Property</th><th class="p-3">Primary contact</th><th class="p-3">Occupants</th><th class="p-3">Payment</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($households as $household)
                    <tr>
                        <td class="p-3 font-medium">{{ $household->household_name }}</td>
                        <td class="p-3">{{ $household->property?->property_number ?: '-' }} {{ $household->property?->street ?: '' }}</td>
                        <td class="p-3">{{ $household->primaryContact?->name ?: '-' }}</td>
                        <td class="p-3">{{ $household->occupants->count() }}</td>
                        <td class="p-3">{{ $household->payment_status }}</td>
                        <td class="p-3 text-right">
                            <a class="text-blue-600" href="{{ route('admin.households.edit', $household) }}">Edit</a>
                        </td>
                    </tr>    
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-zinc-500">{{ $search !== '' ? 'No households match your search.' : 'No households yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $households->links() }}</div>
</x-layouts::app>
