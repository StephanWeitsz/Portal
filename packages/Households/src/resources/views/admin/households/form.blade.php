<x-layouts::app :title="$household->exists ? __('Edit household') : __('Add household')">
    @php($heading = $household->exists ? __('Edit household') : __('Add household'))
    @php($subheading = __('Maintain the household at a property and the people who live there.'))
    @include('admin.partials.header')

    @php($managed = $household->exists && $household->hasManagedResidents())
    @if($managed)
        <p class="mb-4 rounded-lg bg-blue-50 p-3 text-blue-950">This household has verified residents. Only the household name and payment status can be changed here. Manage members through Residents.</p>
    @endif
    <form method="POST" action="{{ $household->exists ? route('admin.households.update', $household) : route('admin.households.store') }}" class="max-w-4xl space-y-6">
        @csrf @if($household->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block text-sm font-medium">Household name<input name="household_name" value="{{ old('household_name', $household->household_name) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
            <label class="block text-sm font-medium">Payment status<select name="payment_status" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach(['current','pending','overdue','inactive'] as $status)<option value="{{ $status }}" @selected(old('payment_status', $household->payment_status ?: 'current') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            @if($managed)
                <input type="hidden" name="property_id" value="{{ $household->property_id }}">
                <input type="hidden" name="primary_contact_id" value="{{ $household->primary_contact_id }}">
                <p>{{ $household->property?->property_number }} {{ $household->property?->street }}</p>
                <p>Primary contact &middot; {{ $household->primaryContact?->name }}</p>
            @else
            <label class="block text-sm font-medium">Linked property<select name="property_id" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"><option value="">None</option>@foreach($properties as $property)<option value="{{ $property->id }}" @selected(old('property_id', $household->property_id) == $property->id)>{{ $property->property_number }} - {{ $property->street }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Primary contact<select name="primary_contact_id" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"><option value="">None</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('primary_contact_id', $household->primary_contact_id) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>@endforeach</select></label>
            @endif
        </div>

        @unless($managed)
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="mb-3 font-medium">Occupants</div>
            @php($occupantRows = old('occupants', $household->occupants->map(fn ($occupant) => [
                'id' => $occupant->id,
                'user_id' => $occupant->user_id,
                'name' => $occupant->name,
                'email' => $occupant->email,
                'phone' => $occupant->phone,
                'relationship' => $occupant->relationship,
                'id_number' => $occupant->id_number,
                'notes' => $occupant->notes,
            ])->all()))
            @php($occupantRows = collect($occupantRows)->concat(array_fill(0, max(1, 5 - count($occupantRows)), []))->values())
            <div class="space-y-3">
                @foreach($occupantRows as $index => $occupant)
                    <div class="grid gap-3 rounded-md border border-zinc-200 p-3 dark:border-zinc-700 md:grid-cols-2 xl:grid-cols-4">
                        <input type="hidden" name="occupants[{{ $index }}][id]" value="{{ $occupant['id'] ?? '' }}">
                        <label class="block text-sm font-medium">Linked user
                            <select name="occupants[{{ $index }}][user_id]" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                                <option value="">No portal account</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" @selected(($occupant['user_id'] ?? null) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-medium">Name
                            <input name="occupants[{{ $index }}][name]" value="{{ $occupant['name'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                        <label class="block text-sm font-medium">Relationship
                            <input name="occupants[{{ $index }}][relationship]" value="{{ $occupant['relationship'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                        <label class="block text-sm font-medium">Email
                            <input type="email" name="occupants[{{ $index }}][email]" value="{{ $occupant['email'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                        <label class="block text-sm font-medium">Phone
                            <input name="occupants[{{ $index }}][phone]" value="{{ $occupant['phone'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                        <label class="block text-sm font-medium">ID number
                            <input name="occupants[{{ $index }}][id_number]" value="{{ $occupant['id_number'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                        <label class="block text-sm font-medium md:col-span-2">Notes
                            <input name="occupants[{{ $index }}][notes]" value="{{ $occupant['notes'] ?? '' }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:bg-zinc-900">
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
        @endunless
        @include('admin.partials.errors')
        <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save household</button>
    </form>
</x-layouts::app>
