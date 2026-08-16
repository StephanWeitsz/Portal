<?php

namespace Packages\Queries\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Packages\Queries\Models\QueryTicket;
use Packages\Queries\Notifications\QueryTicketSubmitted;
use Packages\Queries\Notifications\QueryTicketUpdated;
use Packages\Queries\States\Closed;
use Packages\Queries\States\InProgress;
use Packages\Queries\States\Open;
use Packages\Queries\States\Waiting;

#[Title('Queries')]
class ManageTickets extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public string $category = 'general';

    public string $subject = '';

    public string $description = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $attachments = [];

    public string $filter = 'all';

    public ?int $selectedTicketId = null;

    public ?int $assignedToId = null;

    private const STATE_MAP = [
        'open' => Open::class,
        'in_progress' => InProgress::class,
        'waiting' => Waiting::class,
        'closed' => Closed::class,
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', QueryTicket::class);
        $this->selectedTicketId = request()->integer('ticket') ?: null;
    }

    public function create(): void
    {
        $this->authorize('create', QueryTicket::class);

        $data = $this->validate([
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(QueryTicket::CATEGORIES))],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $ticket = QueryTicket::create([
            'resident_id' => auth()->id(),
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'state' => Open::$name,
        ]);

        foreach ($this->attachments as $attachment) {
            $path = $attachment->store('query-tickets/'.$ticket->id, 'public');

            $ticket->attachments()->create([
                'uploaded_by_id' => auth()->id(),
                'disk' => 'public',
                'path' => $path,
                'original_name' => $attachment->getClientOriginalName(),
                'mime_type' => $attachment->getMimeType(),
                'size' => $attachment->getSize() ?: 0,
            ]);
        }

        activity('queries')
            ->causedBy(auth()->user())
            ->performedOn($ticket)
            ->withProperties(['attachments' => $ticket->attachments()->count()])
            ->log('query ticket submitted');

        Notification::send($this->committeeUsers(), new QueryTicketSubmitted($ticket->load('resident')));

        $this->reset(['subject', 'description', 'attachments']);
        $this->category = 'general';
        $this->selectedTicketId = $ticket->id;
        $this->resetPage();

        session()->flash('status', 'Your query has been submitted.');
    }

    public function selectTicket(int $ticketId): void
    {
        $ticket = QueryTicket::query()->findOrFail($ticketId);
        $this->authorize('view', $ticket);

        $this->selectedTicketId = $ticket->id;
        $this->assignedToId = $ticket->assigned_to_id;
    }

    public function assign(): void
    {
        $ticket = $this->selectedTicket();
        abort_unless($ticket instanceof QueryTicket, 404);
        $this->authorize('assign', $ticket);

        $data = $this->validate([
            'assignedToId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if ($data['assignedToId'] !== null && ! $this->committeeUsers()->contains('id', (int) $data['assignedToId'])) {
            $this->addError('assignedToId', 'Tickets can only be assigned to committee members.');

            return;
        }

        $ticket->update(['assigned_to_id' => $data['assignedToId']]);

        activity('queries')
            ->causedBy(auth()->user())
            ->performedOn($ticket)
            ->withProperties(['assigned_to_id' => $ticket->assigned_to_id])
            ->log('query ticket assigned');

        if ($ticket->assignee) {
            $ticket->assignee->notify(new QueryTicketUpdated($ticket, 'A query ticket has been assigned to you.'));
        }

        session()->flash('status', 'Ticket assignment updated.');
    }

    public function changeState(string $state): void
    {
        $ticket = $this->selectedTicket();
        abort_unless($ticket instanceof QueryTicket, 404);

        $stateClass = self::STATE_MAP[$state] ?? null;
        abort_unless($stateClass !== null, 422);

        $stateClass === Closed::class
            ? $this->authorize('close', $ticket)
            : $this->authorize('update', $ticket);

        $ticket->state->transitionTo($stateClass);
        $ticket->refresh();

        activity('queries')
            ->causedBy(auth()->user())
            ->performedOn($ticket)
            ->withProperties(['state' => $ticket->state::getMorphClass()])
            ->log('query ticket state changed');

        $ticket->resident->notify(new QueryTicketUpdated($ticket, 'Your query is now '.$ticket->state->label().'.'));

        session()->flash('status', 'Ticket state updated.');
    }

    public function selectedTicket(): ?QueryTicket
    {
        if ($this->selectedTicketId === null) {
            return null;
        }

        return $this->ticketQuery()
            ->with(['resident', 'assignee', 'attachments', 'activitiesAsSubject.causer'])
            ->find($this->selectedTicketId);
    }

    public function render(): View
    {
        return view('queries::livewire.pages.manage-tickets', [
            'categories' => QueryTicket::CATEGORIES,
            'tickets' => $this->ticketQuery()->with(['resident', 'assignee'])->latest()->paginate(12),
            'selectedTicket' => $this->selectedTicket(),
            'staffUsers' => $this->committeeUsers(),
            'states' => [
                Open::$name => 'Open',
                InProgress::$name => 'In Progress',
                Waiting::$name => 'Waiting',
                Closed::$name => 'Closed',
            ],
        ]);
    }

    private function ticketQuery()
    {
        $query = QueryTicket::query();

        if (! $this->canManageQueries()) {
            $query->where('resident_id', auth()->id());
        }

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        return $query;
    }

    private function canManageQueries(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can('queries.assign') || $user?->can('queries.close') || $user?->can('queries.delete'));
    }

    private function staffUsers()
    {
        return $this->committeeUsers();
    }

    private function committeeUsers()
    {
        return User::query()
            ->where(function ($query): void {
                $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'committee-member'))
                    ->orWhereHas('committeeProfile');
            })
            ->orderBy('name')
            ->get();
    }
}
