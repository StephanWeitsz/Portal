<x-layouts::app :title="$property->exists ? __('Edit property') : __('Add property')">
    @php($heading = $property->exists ? __('Edit property') : __('Add property'))
    @php($subheading = __('Maintain the core property register.'))
    @include('admin.partials.header')

    <form method="POST" action="{{ $property->exists ? route('admin.properties.update', $property) : route('admin.properties.store') }}" class="max-w-2xl space-y-4">
        @csrf @if($property->exists) @method('PUT') @endif
        <label class="block text-sm font-medium">Property number<input name="property_number" value="{{ old('property_number', $property->property_number) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Street<input name="street" value="{{ old('street', $property->street) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Section<input name="section" value="{{ old('section', $property->section) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"></label>
        <label class="block text-sm font-medium">Status<select name="status" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach(['active','occupied','owned','vacant','inactive'] as $status)<option value="{{ $status }}" @selected(old('status', $property->status ?: 'active') === $status)>{{ str($status)->headline() }}</option>@endforeach</select></label>
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save property</button>
    </form>
</x-layouts::app>
