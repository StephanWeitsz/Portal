<x-layouts::app :title="$household->exists ? __('Edit household') : __('Add household')">
    @php($heading = $household->exists ? __('Edit household') : __('Add household'))
    @php($subheading = __('Create the initial household and attach family or resident members.'))
    @include('admin.partials.header')

    <form method="POST" action="{{ $household->exists ? route('admin.households.update', $household) : route('admin.households.store') }}" class="max-w-4xl space-y-6">
        @csrf @if($household->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium">Household name<input name="household_name" value="{{ old('household_name', $household->household_name) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
            <label class="block text-sm font-medium">Payment status<select name="payment_status" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach(['current','pending','overdue','inactive'] as $status)<option value="{{ $status }}" @selected(old('payment_status', $household->payment_status ?: 'current') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Linked property<select name="property_id" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"><option value="">None</option>@foreach($properties as $property)<option value="{{ $property->id }}" @selected(old('property_id', $household->property_id) == $property->id)>{{ $property->property_number }} - {{ $property->street }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Primary contact<select name="primary_contact_id" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"><option value="">None</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('primary_contact_id', $household->primary_contact_id) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>@endforeach</select></label>
        </div>

        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="mb-3 font-medium">Household members</div>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($users as $user)
                    @php($pivot = $household->users->firstWhere('id', $user->id)?->pivot)
                    <div class="rounded-md border border-zinc-200 p-3 dark:border-zinc-700">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="members[{{ $loop->index }}][user_id]" value="{{ $user->id }}" @checked((bool) $pivot)> <span>{{ $user->name }} <span class="text-zinc-500">{{ $user->email }}</span></span></label>
                        <input name="members[{{ $loop->index }}][relationship]" value="{{ old('members.'.$loop->index.'.relationship', $pivot?->relationship) }}" placeholder="Relationship" class="mt-2 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        <label class="mt-2 flex items-center gap-2 text-xs"><input type="checkbox" name="members[{{ $loop->index }}][is_primary]" value="1" @checked((bool) $pivot?->is_primary)> Primary member</label>
                    </div>
                @endforeach
            </div>
        </div>
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save household</button>
    </form>
</x-layouts::app>
