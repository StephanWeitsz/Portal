<x-layouts::app :title="__('Properties')">
    @php($heading = __('Properties'))
    @php($subheading = __('Erf, unit, and property records.'))
    @php($actionHref = route('admin.properties.create'))
    @php($actionLabel = __('Add property'))
    @include('admin.partials.header')

    <div class="mb-4">
        <livewire:community-import type="properties" />
    </div>

    <form method="GET" action="{{ route('admin.properties.index') }}" class="mb-4 flex flex-col gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 md:flex-row md:items-end">
        <label class="flex-1 text-sm font-medium text-zinc-700 dark:text-zinc-200">
            Search properties
            <input name="search" value="{{ $search }}" type="search" placeholder="Number, street, section, or status" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.properties.index') }}" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Clear</a>
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Number</th><th class="p-3">Street</th><th class="p-3">Section</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($properties as $property)
                    <tr><td class="p-3 font-medium">{{ $property->property_number }}</td><td class="p-3">{{ $property->street }}</td><td class="p-3">{{ $property->section ?: '-' }}</td><td class="p-3">{{ $property->status }}</td><td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.properties.edit', $property) }}">Edit</a></td></tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-zinc-500">{{ $search !== '' ? 'No properties match your search.' : 'No properties yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $properties->links() }}</div>
</x-layouts::app>
