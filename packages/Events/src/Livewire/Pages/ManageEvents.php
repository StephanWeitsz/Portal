<?php

namespace Packages\Events\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Packages\Events\Models\CommunityEvent;
use Packages\Events\Models\CommunityEventRsvp;
use Packages\Events\Notifications\CommunityEventPublished;
use Packages\Events\Notifications\CommunityEventRsvpConfirmed;
use Packages\Events\Services\EventImageUploadService;

#[Title('Events')]
class ManageEvents extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public ?int $selectedEventId = null;

    public ?int $editingEventId = null;

    public string $calendarMonth = '';

    public string $title = '';

    public string $description = '';

    public string $location = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $allDay = false;

    public ?int $rsvpLimit = null;

    public string $rsvpClosesAt = '';

    public bool $proxyVotingEnabled = false;

    public bool $isPublished = true;

    public array $reminderOffsets = [1440, 60];

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploadedImages = [];

    public int $partySize = 1;

    public string $rsvpStatus = CommunityEventRsvp::STATUS_CONFIRMED;

    public string $rsvpNote = '';

    public string $proxyName = '';

    public string $proxyContact = '';

    public function mount(): void
    {
        $this->authorize('viewAny', CommunityEvent::class);
        $this->selectedEventId = request()->integer('event') ?: null;
        $this->calendarMonth = now()->startOfMonth()->toDateString();
        $this->startsAt = now()->addDay()->format('Y-m-d\\TH:i');
        $this->endsAt = now()->addDay()->addHour()->format('Y-m-d\\TH:i');
    }

    public function previousCalendarMonth(): void
    {
        $this->calendarMonth = Carbon::parse($this->calendarMonth)->subMonthNoOverflow()->startOfMonth()->toDateString();
    }

    public function nextCalendarMonth(): void
    {
        $this->calendarMonth = Carbon::parse($this->calendarMonth)->addMonthNoOverflow()->startOfMonth()->toDateString();
    }

    public function currentCalendarMonth(): void
    {
        $this->calendarMonth = now()->startOfMonth()->toDateString();
    }

    public function save(): void
    {
        $uploadService = app(EventImageUploadService::class);

        $event = $this->editingEventId ? CommunityEvent::query()->findOrFail($this->editingEventId) : new CommunityEvent;
        $this->authorize($event->exists ? 'update' : 'create', $event->exists ? $event : CommunityEvent::class);

        $data = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:180'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'allDay' => ['boolean'],
            'rsvpLimit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'rsvpClosesAt' => ['nullable', 'date', 'before_or_equal:startsAt'],
            'proxyVotingEnabled' => ['boolean'],
            'isPublished' => ['boolean'],
            'reminderOffsets' => ['array'],
            'reminderOffsets.*' => ['integer', 'min:15', 'max:43200'],
            'uploadedImages.*' => ['image', 'max:5120'],
        ]);

        $wasPublished = (bool) $event->is_published;

        $event->fill([
            'created_by_id' => $event->exists ? $event->created_by_id : auth()->id(),
            'updated_by_id' => auth()->id(),
            'title' => $data['title'],
            'description' => $data['description'] ?: null,
            'location' => $data['location'] ?: null,
            'starts_at' => Carbon::parse($data['startsAt']),
            'ends_at' => filled($data['endsAt']) ? Carbon::parse($data['endsAt']) : null,
            'all_day' => $data['allDay'],
            'rsvp_limit' => $data['rsvpLimit'],
            'rsvp_closes_at' => filled($data['rsvpClosesAt']) ? Carbon::parse($data['rsvpClosesAt']) : null,
            'proxy_voting_enabled' => $data['proxyVotingEnabled'],
            'is_published' => $data['isPublished'],
            'published_at' => $data['isPublished'] ? ($event->published_at ?? now()) : null,
            'calendar_metadata' => [
                'source' => 'portal',
                'timezone' => config('app.timezone'),
            ],
        ])->save();

        $this->syncReminders($event, $data['reminderOffsets']);
        $uploadService->storeImages($event, $this->uploadedImages, auth()->id());

        if (! $wasPublished && $event->is_published) {
            Notification::send(User::permission('events.view')->get(), new CommunityEventPublished($event));
        }

        activity('events')->causedBy(auth()->user())->performedOn($event)->log($this->editingEventId ? 'event updated' : 'event created');

        $this->resetForm();
        $this->selectedEventId = $event->id;
        $this->resetPage();

        session()->flash('status', 'Event saved.');
    }

    public function edit(int $eventId): void
    {
        $event = CommunityEvent::query()->with('reminders')->findOrFail($eventId);
        $this->authorize('update', $event);

        $this->editingEventId = $event->id;
        $this->selectedEventId = $event->id;
        $this->title = $event->title;
        $this->description = (string) $event->description;
        $this->location = (string) $event->location;
        $this->startsAt = $event->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->endsAt = $event->ends_at?->format('Y-m-d\\TH:i') ?? '';
        $this->allDay = $event->all_day;
        $this->rsvpLimit = $event->rsvp_limit;
        $this->rsvpClosesAt = $event->rsvp_closes_at?->format('Y-m-d\\TH:i') ?? '';
        $this->proxyVotingEnabled = $event->proxy_voting_enabled;
        $this->isPublished = $event->is_published;
        $this->reminderOffsets = $event->reminders->pluck('minutes_before')->all() ?: [1440, 60];
    }

    public function selectEvent(int $eventId): void
    {
        $event = CommunityEvent::query()->findOrFail($eventId);
        $this->authorize('view', $event);
        $this->selectedEventId = $event->id;
    }

    public function rsvp(): void
    {
        $event = $this->selectedEvent();
        abort_unless($event instanceof CommunityEvent, 404);
        $this->authorize('rsvp', $event);

        $data = $this->validate([
            'rsvpStatus' => ['required', 'in:'.implode(',', [
                CommunityEventRsvp::STATUS_CONFIRMED,
                CommunityEventRsvp::STATUS_NOT_ATTENDING,
                CommunityEventRsvp::STATUS_PROXY,
            ])],
            'partySize' => ['required', 'integer', 'min:1', 'max:20'],
            'rsvpNote' => ['nullable', 'string', 'max:1000'],
            'proxyName' => ['nullable', 'string', 'max:160', 'required_if:rsvpStatus,'.CommunityEventRsvp::STATUS_PROXY],
            'proxyContact' => ['nullable', 'string', 'max:160'],
        ]);

        if ($data['rsvpStatus'] === CommunityEventRsvp::STATUS_PROXY && ! $event->proxy_voting_enabled) {
            $this->addError('rsvpStatus', 'Proxy nomination is not enabled for this event.');

            return;
        }

        $existing = $event->rsvps()->where('resident_id', auth()->id())->first();
        $currentPartySize = $existing?->status === CommunityEventRsvp::STATUS_CONFIRMED ? $existing->party_size : 0;
        $remaining = $event->rsvp_limit === null ? null : $event->remainingSpots() + $currentPartySize;

        if ($data['rsvpStatus'] === CommunityEventRsvp::STATUS_CONFIRMED && $remaining !== null && $data['partySize'] > $remaining) {
            $this->addError('partySize', 'Only '.$remaining.' RSVP spot(s) remain.');

            return;
        }

        $rsvp = $event->rsvps()->updateOrCreate(
            ['resident_id' => auth()->id()],
            [
                'party_size' => $data['rsvpStatus'] === CommunityEventRsvp::STATUS_CONFIRMED ? $data['partySize'] : 0,
                'status' => $data['rsvpStatus'],
                'note' => $data['rsvpNote'] ?: null,
                'proxy_name' => $data['rsvpStatus'] === CommunityEventRsvp::STATUS_PROXY ? trim($data['proxyName']) : null,
                'proxy_contact' => $data['rsvpStatus'] === CommunityEventRsvp::STATUS_PROXY && filled($data['proxyContact']) ? trim($data['proxyContact']) : null,
                'cancelled_at' => null,
            ],
        );

        if ($rsvp->status === CommunityEventRsvp::STATUS_CONFIRMED) {
            auth()->user()->notify(new CommunityEventRsvpConfirmed($rsvp->load('event')));
        }

        activity('events')->causedBy(auth()->user())->performedOn($event)->log('event rsvp response saved');

        $this->reset(['rsvpNote', 'proxyName', 'proxyContact']);
        $this->rsvpStatus = CommunityEventRsvp::STATUS_CONFIRMED;

        session()->flash('status', 'RSVP response saved.');
    }

    public function cancelRsvp(): void
    {
        $event = $this->selectedEvent();
        abort_unless($event instanceof CommunityEvent, 404);
        $this->authorize('cancelRsvp', $event);

        $rsvp = $event->rsvps()->where('resident_id', auth()->id())->firstOrFail();
        $rsvp->cancel();

        activity('events')->causedBy(auth()->user())->performedOn($event)->log('event rsvp cancelled');

        session()->flash('status', 'RSVP cancelled.');
    }

    public function selectedEvent(): ?CommunityEvent
    {
        if ($this->selectedEventId === null) {
            return null;
        }

        return $this->eventQuery()
            ->with(['creator', 'images', 'reminders', 'rsvps.resident'])
            ->withCount(['rsvps as confirmed_rsvp_count' => fn ($query) => $query->confirmed()])
            ->find($this->selectedEventId);
    }

    public function render(): View
    {
        return view('events::livewire.pages.manage-events', [
            'events' => $this->eventQuery()->with(['images'])->orderBy('starts_at')->paginate(10),
            'selectedEvent' => $this->selectedEvent(),
            'calendarLabel' => Carbon::parse($this->calendarMonth)->format('F Y'),
            'calendarDays' => $this->calendarDays(),
        ]);
    }

    private function eventQuery()
    {
        $query = CommunityEvent::query();

        if (! auth()->user()->can('events.update')) {
            $query->published();
        }

        return $query;
    }

    private function syncReminders(CommunityEvent $event, array $offsets): void
    {
        $normalizedOffsets = collect($offsets)->map(fn ($offset) => (int) $offset)->filter()->unique()->values();

        $event->reminders()->delete();

        foreach ($normalizedOffsets as $offset) {
            $event->reminders()->create([
                'minutes_before' => $offset,
                'send_at' => $event->starts_at->copy()->subMinutes($offset),
            ]);
        }
    }

    private function calendarDays(): array
    {
        $month = Carbon::parse($this->calendarMonth)->startOfMonth();
        $calendarStart = $month->copy()->subDays(2);
        $calendarEnd = $month->copy()->endOfMonth()->addDays(2);

        $eventsByDate = $this->eventQuery()
            ->whereBetween('starts_at', [$calendarStart->copy()->startOfDay(), $calendarEnd->copy()->endOfDay()])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (CommunityEvent $event): string => $event->starts_at->toDateString());

        $days = [];
        $day = $calendarStart->copy();

        while ($day->lte($calendarEnd)) {
            $dateKey = $day->toDateString();

            $days[] = [
                'date' => $dateKey,
                'day' => $day->day,
                'weekday' => $day->format('D'),
                'isCurrentMonth' => $day->month === $month->month,
                'isToday' => $day->isToday(),
                'events' => $eventsByDate->get($dateKey, collect()),
            ];

            $day->addDay();
        }

        return $days;
    }

    private function resetForm(): void
    {
        $this->reset(['editingEventId', 'title', 'description', 'location', 'rsvpLimit', 'rsvpClosesAt', 'proxyVotingEnabled', 'uploadedImages']);
        $this->startsAt = now()->addDay()->format('Y-m-d\\TH:i');
        $this->endsAt = now()->addDay()->addHour()->format('Y-m-d\\TH:i');
        $this->allDay = false;
        $this->isPublished = true;
        $this->reminderOffsets = [1440, 60];
    }
}
