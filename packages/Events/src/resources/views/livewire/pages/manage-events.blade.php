<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Events</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Create community events, manage RSVP limits, and track attendees.</p>
        </div>

        <a href="{{ route('events.calendar.ics') }}" class="inline-flex rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Download ICS</a>
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(360px,460px)]">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700 md:flex-row md:items-center md:justify-between">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $calendarLabel }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="previousCalendarMonth" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Previous</button>
                        <button type="button" wire:click="currentCalendarMonth" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Today</button>
                        <button type="button" wire:click="nextCalendarMonth" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Next</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 divide-x divide-y divide-zinc-200 dark:divide-zinc-700 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach($calendarDays as $day)
                        <div @class([
                            'min-h-28 p-2',
                            'bg-white dark:bg-zinc-900' => $day['isCurrentMonth'],
                            'bg-zinc-50 text-zinc-400 dark:bg-zinc-950 dark:text-zinc-600' => ! $day['isCurrentMonth'],
                            'ring-2 ring-inset ring-zinc-900 dark:ring-zinc-100' => $day['isToday'],
                        ])>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div>
                                    <div @class([
                                        'flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold',
                                        'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $day['isToday'],
                                        'text-zinc-700 dark:text-zinc-200' => ! $day['isToday'],
                                    ])>{{ $day['day'] }}</div>
                                </div>
                                <div class="text-xs font-medium uppercase text-zinc-500 dark:text-zinc-400">
                                    {{ $day['isToday'] ? 'Today' : $day['weekday'] }}
                                </div>
                            </div>

                            <div class="space-y-1">
                                @foreach($day['events'] as $calendarEvent)
                                    <button type="button" wire:click="selectEvent({{ $calendarEvent->id }})" class="block w-full rounded-md bg-blue-50 px-2 py-1 text-left text-xs font-medium text-blue-800 hover:bg-blue-100 dark:bg-blue-950 dark:text-blue-200 dark:hover:bg-blue-900">
                                        <span class="block truncate">{{ $calendarEvent->all_day ? 'All day' : $calendarEvent->starts_at?->format('H:i') }} · {{ $calendarEvent->title }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            @can('create', \Packages\Events\Models\CommunityEvent::class)
                <form wire:submit="save" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingEventId ? 'Edit event' : 'New event' }}</h2>
                        <label class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                            <input wire:model="isPublished" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
                            Published
                        </label>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Title
                            <input wire:model="title" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Description
                            <textarea wire:model="description" rows="3" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                            @error('description') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Location
                            <input wire:model="location" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('location') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">RSVP limit
                            <input wire:model="rsvpLimit" type="number" min="1" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('rsvpLimit') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Starts
                            <input wire:model="startsAt" type="datetime-local" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('startsAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Ends
                            <input wire:model="endsAt" type="datetime-local" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('endsAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">RSVP closes
                            <input wire:model="rsvpClosesAt" type="datetime-local" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('rsvpClosesAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="flex items-center gap-2 pt-7 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                            <input wire:model="proxyVotingEnabled" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
                            Allow proxy nomination
                        </label>

                        <label class="flex items-center gap-2 pt-7 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                            <input wire:model="allDay" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
                            All day
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Images
                            <input wire:model="uploadedImages" type="file" multiple accept="image/*" class="mt-1 w-full rounded-md border border-zinc-300 p-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('uploadedImages.*') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <div>
                        <div class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">Reminders</div>
                        <div class="grid gap-2 md:grid-cols-3">
                            @foreach([60 => '1 hour', 1440 => '1 day', 10080 => '1 week'] as $minutes => $label)
                                <label class="flex items-center gap-2 rounded-md border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700">
                                    <input wire:model="reminderOffsets" value="{{ $minutes }}" type="checkbox" class="rounded border-zinc-300 dark:border-zinc-700">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Save event</button>
                </form>
            @endcan

            <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Upcoming events</h2>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($events as $event)
                        <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between">
                            <div class="flex items-center gap-4">
                                @if($event->images->first())
                                    <img src="{{ $event->images->first()->url() }}" alt="" class="h-16 w-20 rounded-md object-cover">
                                @endif
                                <div>
                                    <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $event->title }}</div>
                                    <div class="text-sm text-zinc-600 dark:text-zinc-300">{{ $event->starts_at?->format('Y-m-d H:i') }} · {{ $event->location ?: 'Location TBC' }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                @if(! $event->is_published)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200">Draft</span>
                                @endif
                                <button type="button" wire:click="selectEvent({{ $event->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                                @can('update', $event)
                                    <button type="button" wire:click="edit({{ $event->id }})" class="text-sm font-medium text-zinc-700 hover:text-zinc-900 dark:text-zinc-200">Edit</button>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">No events found.</div>
                    @endforelse
                </div>

                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    {{ $events->links() }}
                </div>
            </div>
        </div>

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedEvent)
                @php
                    $myRsvp = $selectedEvent->rsvps->firstWhere('resident_id', auth()->id());
                    $confirmedAttendees = $selectedEvent->confirmedAttendees();
                    $remaining = $selectedEvent->remainingSpots();
                @endphp

                <div class="space-y-5">
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedEvent->title }}</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedEvent->starts_at?->format('Y-m-d H:i') }}{{ $selectedEvent->ends_at ? ' - '.$selectedEvent->ends_at->format('H:i') : '' }}</p>
                    </div>

                    @if($selectedEvent->images->isNotEmpty())
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($selectedEvent->images as $image)
                                <img src="{{ $image->url() }}" alt="" class="aspect-video w-full rounded-md object-cover">
                            @endforeach
                        </div>
                    @endif

                    <dl class="grid gap-3 text-sm">
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Location</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedEvent->location ?: 'TBC' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Attendees</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $confirmedAttendees }}{{ $selectedEvent->rsvp_limit ? ' / '.$selectedEvent->rsvp_limit : '' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">RSVP spots</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $remaining === null ? 'Open' : $remaining.' remaining' }}</dd></div>
                        <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Proxy nomination</dt><dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedEvent->proxy_voting_enabled ? 'Enabled' : 'Not applicable' }}</dd></div>
                        @if($selectedEvent->description)
                            <div><dt class="font-medium text-zinc-700 dark:text-zinc-200">Details</dt><dd class="whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $selectedEvent->description }}</dd></div>
                        @endif
                    </dl>

                    @if($myRsvp?->status === \Packages\Events\Models\CommunityEventRsvp::STATUS_CONFIRMED)
                        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
                            You are attending with {{ $myRsvp->party_size }} attendee(s).
                        </div>
                        @can('cancelRsvp', $selectedEvent)
                            <button type="button" wire:click="cancelRsvp" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Cancel RSVP</button>
                        @endcan
                    @elseif(in_array($myRsvp?->status, [\Packages\Events\Models\CommunityEventRsvp::STATUS_NOT_ATTENDING, \Packages\Events\Models\CommunityEventRsvp::STATUS_PROXY], true))
                        <div class="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-200">
                            @if($myRsvp->status === \Packages\Events\Models\CommunityEventRsvp::STATUS_PROXY)
                                You nominated {{ $myRsvp->proxy_name }} as your proxy.
                            @else
                                You marked that you will not attend.
                            @endif
                        </div>
                        @can('cancelRsvp', $selectedEvent)
                            <button type="button" wire:click="cancelRsvp" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Clear response</button>
                        @endcan
                    @else
                        @can('rsvp', $selectedEvent)
                            <form wire:submit="rsvp" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Response
                                    <select wire:model.live="rsvpStatus" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        <option value="confirmed">Attend</option>
                                        <option value="not_attending">Not attending</option>
                                        @if($selectedEvent->proxy_voting_enabled)
                                            <option value="proxy">Nominate a proxy</option>
                                        @endif
                                    </select>
                                    @error('rsvpStatus') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </label>
                                @if($rsvpStatus === \Packages\Events\Models\CommunityEventRsvp::STATUS_CONFIRMED)
                                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Attendees
                                        <input wire:model="partySize" type="number" min="1" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        @error('partySize') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                @endif
                                @if($rsvpStatus === \Packages\Events\Models\CommunityEventRsvp::STATUS_PROXY)
                                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Proxy name
                                        <input wire:model="proxyName" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        @error('proxyName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Proxy contact
                                        <input wire:model="proxyContact" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        @error('proxyContact') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                @endif
                                <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Note
                                    <textarea wire:model="rsvpNote" rows="2" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                                </label>
                                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Save response</button>
                            </form>
                        @endcan
                    @endif

                    @can('update', $selectedEvent)
                        <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Attendee tracking</h3>
                            <div class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                                @forelse($selectedEvent->rsvps->whereIn('status', [\Packages\Events\Models\CommunityEventRsvp::STATUS_CONFIRMED, \Packages\Events\Models\CommunityEventRsvp::STATUS_NOT_ATTENDING, \Packages\Events\Models\CommunityEventRsvp::STATUS_PROXY]) as $rsvp)
                                    <div class="py-2 text-sm text-zinc-700 dark:text-zinc-200">
                                        <div class="font-medium">{{ $rsvp->resident?->name }} · {{ str_replace('_', ' ', ucfirst($rsvp->status)) }}</div>
                                        <div class="text-xs text-zinc-500">
                                            @if($rsvp->status === \Packages\Events\Models\CommunityEventRsvp::STATUS_CONFIRMED)
                                                {{ $rsvp->party_size }} attendee(s)
                                            @elseif($rsvp->status === \Packages\Events\Models\CommunityEventRsvp::STATUS_PROXY)
                                                Proxy: {{ $rsvp->proxy_name }}{{ $rsvp->proxy_contact ? ' · '.$rsvp->proxy_contact : '' }}
                                            @endif
                                            {{ $rsvp->note ? ' · Note: '.$rsvp->note : '' }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-2 text-sm text-zinc-500">No RSVP responses yet.</div>
                                @endforelse
                            </div>
                        </div>
                    @endcan
                </div>
            @else
                <div class="text-sm text-zinc-500">Select an event to view details.</div>
            @endif
        </aside>
    </div>
</div>
