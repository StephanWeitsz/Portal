<x-layouts::app :title="__('Review resident registration')">
    @php($heading = __('Review resident registration'))
    @php($subheading = $application->applicant_name.' - '.$application->applicant_email)
    @include('admin.partials.header')

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="space-y-4">
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="mb-3 text-lg font-semibold">{{ __('Registration details') }}</h2>
                <dl class="grid gap-3 text-sm md:grid-cols-2">
                    <div><dt class="text-zinc-500">{{ __('Property') }}</dt><dd class="font-medium">{{ $application->property?->property_number }} {{ $application->property?->street }}</dd></div>
                    <div><dt class="text-zinc-500">{{ __('Status') }}</dt><dd class="font-medium">{{ $application->statusLabel() }}</dd></div>
                    <div><dt class="text-zinc-500">{{ __('Phone') }}</dt><dd class="font-medium">{{ $application->phone ?: '-' }}</dd></div>
                    <div><dt class="text-zinc-500">{{ __('ID/passport') }}</dt><dd class="font-medium">{{ $application->id_number ?: '-' }}</dd></div>
                    <div><dt class="text-zinc-500">{{ __('Relationship') }}</dt><dd class="font-medium">{{ $application->relationship }}</dd></div>
                    <div><dt class="text-zinc-500">{{ __('Occupancy type') }}</dt><dd class="font-medium">{{ \App\Models\ResidentApplication::registrationOccupancyTypes()[$application->occupancy_type] ?? 'Needs classification' }}
                        {{ \App\Models\ResidentApplication::RESIDENCE[$application->owner_residence] ?? '' }}</dd></div>
                </dl>
                @if($application->application_notes)
                    <div class="mt-4 text-sm">
                        <div class="text-zinc-500">{{ __('Resident details') }}</div>
                        <p class="mt-1 whitespace-pre-line">{{ $application->application_notes }}</p>
                    </div>
                @endif
                @if($application->proofUrl())
                    <a href="{{ $application->proofUrl() }}" target="_blank" class="mt-4 inline-block text-sm font-medium text-blue-600">
                        {{ __('Open proof document') }}@if($application->proof_original_name) - {{ $application->proof_original_name }} @endif
                    </a>
                @endif
            </div>

            @if($application->review_notes)
                <div class="rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700">
                    <div class="font-medium">{{ __('Review notes') }}</div>
                    <p class="mt-1 whitespace-pre-line">{{ $application->review_notes }}</p>
                </div>
            @endif
        </section>

        <aside class="space-y-4">
            @if($application->status === 'pending')
                <form method="POST" action="{{ route('admin.resident-applications.approve', $application) }}" class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    @csrf
                    @foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
                    <label class="block">Verified registration type
                        <select required name="occupancy_type" class="w-full rounded-md dark:bg-zinc-900">
                            <option value="">Select type</option>
                            @foreach(\App\Models\ResidentApplication::registrationOccupancyTypes() as $key => $label)
                                <option value="{{ $key }}" @selected(old('occupancy_type', $application->occupancy_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">Owner lives at property
                        <select name="owner_residence" class="w-full rounded-md dark:bg-zinc-900">
                            <option value="">Select if owner</option>
                            @foreach(\App\Models\ResidentApplication::RESIDENCE as $key => $label)
                                <option value="{{ $key }}" @selected(old('owner_residence', $application->owner_residence) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">Verified ownership share (%)
                        <input type="number" min="0.01" max="100" step="0.01" name="ownership_percentage" value="{{ old('ownership_percentage') }}" class="w-full rounded-md">
                        <small>Leave blank for a tenant or a sole owner (100%).</small>
                    </label>
                    <label class="block text-sm font-medium">{{ __('Verification notes') }}
                        <textarea name="review_notes" rows="4" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-950">{{ old('review_notes') }}</textarea>
                    </label>
                    <button class="w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-600">{{ __('Verify registration') }}</button>
                </form>

                <form method="POST" action="{{ route('admin.resident-applications.reject', $application) }}" class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    @csrf
                    <label class="block text-sm font-medium">{{ __('Reason verification failed') }}
                        <textarea name="review_notes" rows="4" required class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-950">{{ old('review_notes') }}</textarea>
                    </label>
                    <button class="w-full rounded-md bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">{{ __('Mark as unable to verify') }}</button>
                </form>
            @else
                <div class="rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700">
                    {{ __('Reviewed by') }} {{ $application->reviewer?->name ?? __('Unknown') }} {{ $application->reviewed_at?->format('Y-m-d H:i') }}
                </div>
            @endif

            @include('admin.partials.errors')
        </aside>
    </div>
</x-layouts::app>
