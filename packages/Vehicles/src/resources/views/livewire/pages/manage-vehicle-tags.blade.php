<div class="space-y-6">
    @if (auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']))
        <livewire:community-import type="vehicles" />
    @endif

    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Vehicle tags</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Submit and track your household vehicle tag applications.</p>
        </div>

        <div class="grid w-full gap-3 md:w-auto md:grid-cols-[minmax(260px,360px)_minmax(150px,180px)] md:items-end">
            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Search
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900"
                    placeholder="Registration, tag, property, or occupant"
                >
            </label>

            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Status
                <select wire:model.live="filter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <option value="all">All</option>
                    @foreach($states as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(340px,420px)]">
        <div class="space-y-6">
            @can('create', \Packages\Vehicles\Models\VehicleTagApplication::class)
                <form wire:submit="submit" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">New application</h2>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Resident
                            <input type="search" wire:model.live.debounce.300ms="residentSearch" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="{{ __('Type at least 3 letters') }}">
                            @if ($occupantId)
                                <button type="button" wire:click="clearResident" class="mt-1 text-xs text-blue-600">{{ __('Clear resident') }}</button>
                            @endif
                            @if (! $occupantId && mb_strlen(trim($residentSearch)) >= 3 && $occupants->isNotEmpty())
                                <div class="mt-1 max-h-44 overflow-auto rounded-md border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @foreach($occupants as $occupant)
                                        <button type="button" wire:click="selectResident({{ $occupant->id }})" class="block w-full px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                            <span class="block font-medium">{{ $occupant->displayName() }}</span>
                                            @if($occupant->household?->property)
                                                <span class="block text-xs text-zinc-500">{{ $occupant->household->property->property_number }} {{ $occupant->household->property->street }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @elseif (! $occupantId && mb_strlen(trim($residentSearch)) >= 3)
                                <div class="mt-1 rounded-md border border-zinc-200 px-3 py-2 text-sm text-zinc-500 dark:border-zinc-700">{{ __('No matching residents found.') }}</div>
                            @endif
                            @error('occupantId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Make
                            <input wire:model="make" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('make') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Model
                            <input wire:model="model" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('model') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Color
                            <input wire:model="color" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('color') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Plate number
                            <input wire:model="plateNumber" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm uppercase dark:border-zinc-700 dark:bg-zinc-950">
                            @error('plateNumber') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Reason
                            <select wire:model.live="applicationReason" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @foreach($applicationReasons as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('applicationReason') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        @if($applicationReason === 'replaced_car')
                            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Old registration
                                <input wire:model="replacedPlateNumber" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm uppercase dark:border-zinc-700 dark:bg-zinc-950">
                                @error('replacedPlateNumber') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>
                        @endif

                        @if($applicationReason === 'other')
                            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Other reason
                                <input wire:model="otherReason" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @error('otherReason') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>
                        @endif
                    </div>

                    <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Submit application</button>
                </form>
            @endcan

            <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Applications</h2>
                        @if(trim($search) !== '')
                            <button type="button" wire:click="clearSearch" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">Clear search</button>
                        @endif
                    </div>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($applications as $application)
                        <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $application->plate_number }}</div>
                                <div class="text-sm text-zinc-600 dark:text-zinc-300">{{ $application->vehicleDescription() }} - {{ $application->reasonLabel() }}</div>
                                <div class="text-xs text-zinc-500">
                                    @if($application->household?->property)
                                        {{ $application->household->property->property_number }} {{ $application->household->property->street }}
                                    @else
                                        No property linked
                                    @endif
                                    @if($application->occupant) - {{ $application->occupant->displayName() }} @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $application->state->label() }}</span>
                                <button type="button" wire:click="selectApplication({{ $application->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">
                            {{ trim($search) !== '' ? 'No vehicle tag applications match your search.' : 'No vehicle tag applications found.' }}
                        </div>
                    @endforelse
                </div>

                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    {{ $applications->links() }}
                </div>
            </div>
        </div>

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedApplication)
                <div class="space-y-5">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedApplication->plate_number }}</h2>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->vehicleDescription() }}</p>
                            </div>
                            <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $selectedApplication->state->label() }}</span>
                        </div>
                    </div>

                    <dl class="grid gap-3 text-sm">
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Resident</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->resident?->name }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Dispaly Name</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->occupant?->displayName() ?? '-' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Reason</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->reasonLabel() }}</dd></div>
                        @if($selectedApplication->replaced_plate_number)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Old registration</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->replaced_plate_number }}</dd></div>
                        @endif
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Household</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->household?->household_name ?? 'Not linked' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Property</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->household?->property?->property_number ?? '-' }} {{ $selectedApplication->household?->property?->street ?? '' }}</dd></div>
                        @if($selectedApplication->tag_number)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Tag number</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->tag_number }}</dd></div>
                        @endif
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Submitted</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->created_at?->format('Y-m-d H:i') }}</dd></div>
                        @if($selectedApplication->approved_at)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Approved</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->approved_at->format('Y-m-d H:i') }} by {{ $selectedApplication->approver?->name ?? 'System' }}</dd></div>
                        @endif
                        @if($selectedApplication->rejection_reason)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Rejection reason</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->rejection_reason }}</dd></div>
                        @endif
                        @if($selectedApplication->qr_code_payload)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">QR payload</dt><dd class="break-all text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->qr_code_payload }}</dd></div>
                        @endif
                    </dl>

                    @if($selectedApplication->state->label() == "Approved")
                        @can('downloadConfirmation', $selectedApplication)
                            <a href="{{ route('vehicles.tags.confirmation', $selectedApplication) }}" class="inline-flex rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Download confirmation</a>
                        @endcan
                    @endif
                </div>
            @else
                <div class="text-sm text-zinc-500">Select an application to review details.</div>
            @endif
        </aside>
    </div>
</div>
