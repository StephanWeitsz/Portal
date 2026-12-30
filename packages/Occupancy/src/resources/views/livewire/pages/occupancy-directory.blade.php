
<section class="flex h-full w-full flex-1 flex-col gap-6">
    @if (auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']))
        <livewire:community-import type="residents" />
    @endif

    <div class="flex flex-col gap-1">
        <flux:heading size="xl">{{ __('Residents') }}</flux:heading>
        <flux:subheading>{{ __('Resident, tenant, and owner history by property.') }}</flux:subheading>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    @canany(['occupancy.create', 'occupancy.update'])
        <form wire:submit="save" class="@container space-y-5 rounded-lg border border-neutral-200 bg-white p-4 sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg">{{ $editingId ? __('Edit resident') : __('Add resident') }}</flux:heading>
                @if ($editingId)
                    <button type="button" wire:click="resetForm" class="rounded-md px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100 dark:text-neutral-200 dark:hover:bg-neutral-800">{{ __('Cancel') }}</button>
                @endif
            </div>

            <div class="grid gap-x-5 gap-y-4 @lg:grid-cols-2 @4xl:grid-cols-3">
                <label class="block text-sm font-medium">
                    {{ __('Linked user') }}
                    <input type="search" wire:model.live.debounce.300ms="userSearch" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" placeholder="{{ __('Type at least 3 letters') }}">
                    @if ($resident_id)
                        <button type="button" wire:click="clearLinkedUser" class="mt-1 text-xs text-blue-600">{{ __('Clear linked user') }}</button>
                    @endif
                    @if (mb_strlen(trim($userSearch)) >= 3 && $users->isNotEmpty())
                        <div class="mt-1 max-h-44 overflow-auto rounded-md border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-950">
                            @foreach ($users as $user)
                                <button type="button" wire:click="selectLinkedUser({{ $user->id }})" class="block w-full px-3 py-2 text-left text-sm hover:bg-neutral-100 dark:hover:bg-neutral-800">
                                    <span class="block font-medium">{{ $user->name }}</span>
                                    <span class="block text-xs text-neutral-500">{{ $user->email }}</span>
                                </button>
                            @endforeach
                        </div>
                    @elseif (mb_strlen(trim($userSearch)) >= 3)
                        <div class="mt-1 rounded-md border border-neutral-200 px-3 py-2 text-sm text-neutral-500 dark:border-neutral-700">{{ __('No matching users found.') }}</div>
                    @endif
                    @error('resident_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Resident name') }}
                    <input wire:model="occupant_name" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                    @error('occupant_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('ID number') }}
                    <input wire:model="occupant_id_number" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_id_number') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Email') }}
                    <input type="email" wire:model="occupant_email" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Phone') }}
                    <input wire:model="occupant_phone" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    {{ __('Relationship') }}
                    <input wire:model="occupant_relationship" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                    @error('occupant_relationship') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="border-t border-neutral-200 pt-5 dark:border-neutral-700">
                <flux:heading>{{ __('Occupancy details') }}</flux:heading>
                <div class="mt-4 grid gap-x-5 gap-y-4 @lg:grid-cols-2">
                    <label class="block text-sm font-medium">
                        {{ __('Property') }}
                        @if ($canViewAllCommunityData)
                            <select wire:model="property_id" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                                <option value="">{{ __('Select property') }}</option>
                                @foreach ($properties as $property)
                                    <option value="{{ $property->id }}">{{ $property->property_number }} - {{ $property->street }}</option>
                                @endforeach
                            </select>
                        @else
                            <select wire:model="property_id" class="mt-1 w-full rounded-md border-neutral-300 bg-neutral-100 dark:bg-neutral-900" required>
                                @foreach ($properties as $property)
                                    <option value="{{ $property->id }}">{{ $property->property_number }} - {{ $property->street }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('property_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        {{ __('Status') }}
                        <select wire:model="status" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                        @error('status') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        {{ __('Start date') }}
                        <input type="date" wire:model="start_date" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950" required>
                        @error('start_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        {{ __('End date') }}
                        <input type="date" wire:model="end_date" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950">
                        @error('end_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                </div>
            </div>

            <label class="block text-sm font-medium">
                {{ __('Notes') }}
                <textarea rows="2" wire:model="occupant_notes" class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950"></textarea>
                @error('occupant_notes') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <button class="rounded-md bg-neutral-950 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950">
                {{ $editingId ? __('Update resident') : __('Create resident') }}
            </button>
        </form>
    @endcanany

    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <label class="block w-full text-sm font-medium md:max-w-md">
            {{ __('Search residents') }}
            <input
                type="search"
                wire:model.live.debounce.300ms="recordSearch"
                class="mt-1 w-full rounded-md border-neutral-300 dark:bg-neutral-950"
                placeholder="{{ __('Name, email, phone, property, or status') }}"
            >
        </label>

        @if (trim($recordSearch) !== '')
            <button type="button" wire:click="clearRecordSearch" class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                {{ __('Clear search') }}
            </button>
        @endif
    </div>

    <div class="overflow-x-auto rounded-lg border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">{{ __('Property') }}</th>
                    <th class="px-4 py-3">{{ __('Resident') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Start') }}</th>
                    <th class="px-4 py-3">{{ __('End') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @php($review = session('roleReview'))
                @forelse ($occupancies as $occupancy)
                    @php($reviewFailed = ($review['occupancy'] ?? null) === $occupancy->id)
                    <tr id="resident-{{ $occupancy->id }}" wire:key="resident-{{ $occupancy->id }}" @class(['scroll-mt-32', 'bg-blue-50/60 dark:bg-blue-950/20' => $linkedPropertyIds->contains($occupancy->property_id)])>
                        <td class="px-4 py-3 font-medium">
                            {{ $occupancy->property?->property_number }} {{ $occupancy->property?->street ? '- '.$occupancy->property->street : '' }}
                            @if ($linkedPropertyIds->contains($occupancy->property_id))
                                <span class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900 dark:text-blue-100">{{ __('Your property') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $occupancy->occupant?->displayName() ?? $occupancy->resident?->name }}</div>
                            @if(session('verifiedOccupancy') === $occupancy->id)
                                <p role="status" class="text-emerald-700 dark:text-emerald-300">Household role verified.</p>
                            @endif
                            @if($reviewFailed)
                                <div role="alert" class="mt-2 min-w-56 max-w-md rounded-lg border border-red-300 bg-red-50 p-3 text-red-900 dark:bg-red-950 dark:text-red-100">
                                    <strong>Role not saved</strong>
                                    @foreach($review['messages'] as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            @endif
                            @if ($occupancy->resident || $occupancy->occupant?->user)
                                <div class="text-xs text-neutral-500">{{ __('Portal user') }}</div>
                            @else
                                <div class="text-xs text-neutral-500">{{ __('No portal account') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ str($occupancy->household_role ?? $occupancy->status)->headline() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->start_date?->toFormattedDateString() }}</td>
                        <td class="px-4 py-3">{{ $occupancy->end_date?->toFormattedDateString() ?? __('Current') }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($occupancy->household_role)
                                @if(!$occupancy->end_date && $occupancy->household_role === 'primary_tenant')
                                    <a href="{{ route('household.index') }}" class="text-blue-600">Tenancy records</a>
                                @endif
                            @else
                            @if(!$occupancy->end_date && auth()->user()->hasAnyRole(['managing-agent', 'hoa-admin', 'super-admin']))
                                <details class="mb-2 text-left" @if($reviewFailed) open @endif>
                                    <summary class="cursor-pointer text-amber-700">Needs review</summary>
                                    <form method="POST" action="{{ route('admin.occupancy.classify', $occupancy->id) }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="recordSearch" value="{{ $recordSearch }}">
                                        <select required name="role" class="rounded-md dark:bg-zinc-900">
                                            <option value="">Select verified role</option>
                                            <option value="resident_owner" @selected($reviewFailed && $review['role'] === 'resident_owner')>Resident owner</option>
                                            <option value="primary_tenant" @selected($reviewFailed && $review['role'] === 'primary_tenant')>Primary tenant</option>
                                            <option value="owner_member" @selected($reviewFailed && $review['role'] === 'owner_member')>Owner household member</option>
                                            <option value="tenant_member" @selected($reviewFailed && $review['role'] === 'tenant_member')>Tenant household member</option>
                                        </select>
                                        <label class="block"><input type="checkbox" name="verified" required> I verified this household role</label>
                                        <button class="text-blue-600">Confirm role</button>
                                    </form>
                                </details>
                            @endif
                            @can('occupancy.update')
                                <button type="button" wire:click="edit({{ $occupancy->id }})" class="text-sm text-blue-600">{{ __('Edit') }}</button>
                                @if ($occupancy->end_date === null)
                                    <button type="button" wire:click="end({{ $occupancy->id }})" wire:confirm="{{ __('End this resident record today?') }}" class="ml-3 text-sm text-amber-700">{{ __('End') }}</button>
                                @endif
                            @endcan
                            @can('occupancy.delete')
                                <button type="button" wire:click="delete({{ $occupancy->id }})" wire:confirm="{{ __('Deactivate this resident record?') }}" class="ml-3 text-sm text-red-600">{{ __('Deactivate') }}</button>
                            @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-500">
                            {{ trim($recordSearch) !== '' ? __('No resident records match your search.') : __('No resident records yet.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
