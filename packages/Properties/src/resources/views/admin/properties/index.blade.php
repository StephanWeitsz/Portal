<x-layouts::app :title="__('Properties')">
    @php($heading = __('Properties'))
    @php($subheading = __('Erf, unit, and property records.'))
    @php($actionHref = route('admin.properties.create'))
    @php($actionLabel = __('Add property'))
    @include('admin.partials.header')

    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Number</th><th class="p-3">Street</th><th class="p-3">Section</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($properties as $property)
                    <tr><td class="p-3 font-medium">{{ $property->property_number }}</td><td class="p-3">{{ $property->street }}</td><td class="p-3">{{ $property->section ?: '-' }}</td><td class="p-3">{{ $property->status }}</td><td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.properties.edit', $property) }}">Edit</a></td></tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-zinc-500">No properties yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $properties->links() }}</div>
</x-layouts::app>
