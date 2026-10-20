<div class="space-y-6">
    @if (auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']))
        <livewire:community-import type="vehicles" />
    @endif

    @php($heading = __('Vehicle approvals'))
    @php($subheading = __('Review household-linked vehicle tag applications and record approval decisions.'))
    @include('admin.partials.header')

    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Approve, reject, and mark vehicle tags as collected.</p>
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
                            <button type="button" wire:click="selectApplication({{ $application->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">Review</button>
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

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedApplication)
                <div class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedApplication->plate_number }}</h2>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->vehicleDescription() }}</p>
                        </div>
                        <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $selectedApplication->state->label() }}</span>
                    </div>

                    <dl class="grid gap-3 text-sm">
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Resident</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->resident?->name }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Resident on property</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->occupant?->displayName() ?? '-' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Reason</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->reasonLabel() }}</dd></div>
                        @if($selectedApplication->replaced_plate_number)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Old registration</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->replaced_plate_number }}</dd></div>
                        @endif
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Household</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->household?->household_name ?? 'Not linked' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Property</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->household?->property?->property_number ?? '-' }} {{ $selectedApplication->household?->property?->street ?? '' }}</dd></div>
                        @if($selectedApplication->tag_number)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Tag number</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->tag_number }}</dd></div>
                        @endif
                        @if($selectedApplication->fee_received_at)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Fee received</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->fee_received_at->format('Y-m-d H:i') }}</dd></div>
                        @endif
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Submitted</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->created_at?->format('Y-m-d H:i') }}</dd></div>
                        @if($selectedApplication->approved_at)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Approved</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->approved_at->format('Y-m-d H:i') }} by {{ $selectedApplication->approver?->name ?? 'System' }}</dd></div>
                        @endif
                        @if($selectedApplication->rejection_reason)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Rejection reason</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedApplication->rejection_reason }}</dd></div>
                        @endif
                    </dl>

                    @can('approve', $selectedApplication)
                        @if($selectedApplication->state instanceof \Packages\Vehicles\States\Pending)
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="approve" class="rounded-md bg-green-700 px-3 py-2 text-sm font-medium text-white">Approve</button>
                            </div>

                            <form wire:submit="reject" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Rejection reason
                                    <textarea wire:model="rejectionReason" rows="3" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                                    @error('rejectionReason') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </label>
                                <button type="submit" class="rounded-md bg-red-700 px-3 py-2 text-sm font-medium text-white">Reject</button>
                            </form>
                        @endif
                    @endcan

                    @can('collect', $selectedApplication)
                        @if($selectedApplication->state instanceof \Packages\Vehicles\States\Approved)
                            <form wire:submit="markCollected" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Tag number
                                    <input wire:model="tagNumber" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @error('tagNumber') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </label>
                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Fee amount
                                    <input wire:model="tagFeeAmount" type="number" min="0" step="0.01" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @error('tagFeeAmount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </label>
                                <button type="submit" class="rounded-md border border-zinc-300 m-2 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Mark complete</button>
                            </form>
                        @endif
                    @endcan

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
