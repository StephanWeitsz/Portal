<?php

namespace Packages\Incidents\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\Notifications\IncidentReportSubmitted;
use Packages\Incidents\Notifications\IncidentReportUpdated;
use Packages\Incidents\States\Closed;
use Packages\Incidents\States\Investigating;
use Packages\Incidents\States\Reported;
use Packages\Incidents\States\Resolved;
use Packages\Properties\Models\Property;

#[Title('Incidents')]
class ManageIncidents extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public string $category = 'security';

    public string $source = 'portal';

    public string $severity = 'medium';

    public string $title = '';

    public string $description = '';

    public string $location = '';

    public string $occurredAt = '';

    public ?int $propertyId = null;

    public string $reporterName = '';

    public string $reporterContact = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $attachments = [];

    public string $filter = 'all';

    public string $categoryFilter = 'all';

    public string $search = '';

    public ?int $selectedIncidentId = null;

    public ?int $assignedToId = null;

    public string $actionsTaken = '';

    public string $resolution = '';

    private const STATE_MAP = [
        'reported' => Reported::class,
        'investigating' => Investigating::class,
        'resolved' => Resolved::class,
        'closed' => Closed::class,
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', IncidentReport::class);
        $this->selectedIncidentId = request()->integer('incident') ?: null;
        $this->source = $this->canManageIncidents() ? 'whatsapp' : 'portal';
    }

    public function create(): void
    {
        $this->authorize('create', IncidentReport::class);

        $data = $this->validate([
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(IncidentReport::CATEGORIES))],
            'source' => ['required', 'string', 'in:'.implode(',', array_keys(IncidentReport::SOURCES))],
            'severity' => ['required', 'string', 'in:'.implode(',', array_keys(IncidentReport::SEVERITIES))],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:180'],
            'occurredAt' => ['nullable', 'date'],
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'reporterName' => ['nullable', 'string', 'max:160'],
            'reporterContact' => ['nullable', 'string', 'max:160'],
            'attachments' => ['array', 'max:8'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $actor = auth()->user();
        $source = $this->canManageIncidents() ? $data['source'] : 'portal';

        $incident = IncidentReport::query()->create([
            'reported_by_id' => $actor?->id,
            'captured_by_id' => $actor?->id,
            'property_id' => $data['propertyId'],
            'reporter_name' => blank($data['reporterName']) ? null : trim($data['reporterName']),
            'reporter_contact' => blank($data['reporterContact']) ? null : trim($data['reporterContact']),
            'category' => $data['category'],
            'source' => $source,
            'severity' => $data['severity'],
            'state' => Reported::$name,
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => blank($data['location']) ? null : trim($data['location']),
            'occurred_at' => filled($data['occurredAt']) ? $data['occurredAt'] : null,
            'reported_at' => now(),
        ]);

        $incident->forceFill(['reference_number' => sprintf('INC-%s-%05d', now()->format('Y'), $incident->id)])->save();

        foreach ($this->attachments as $attachment) {
            $path = $attachment->store('incident-reports/'.$incident->id, 'public');

            $incident->attachments()->create([
                'uploaded_by_id' => $actor?->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => $attachment->getClientOriginalName(),
                'mime_type' => $attachment->getMimeType(),
                'size' => $attachment->getSize() ?: 0,
            ]);
        }

        activity('incidents')
            ->causedBy($actor)
            ->performedOn($incident)
            ->withProperties(['attachments' => $incident->attachments()->count(), 'source' => $source])
            ->log('incident report captured');

        Notification::send($this->committeeUsers(), new IncidentReportSubmitted($incident->load('reportedBy')));

        $this->reset(['title', 'description', 'location', 'occurredAt', 'propertyId', 'reporterName', 'reporterContact', 'attachments']);
        $this->category = 'security';
        $this->severity = 'medium';
        $this->source = $this->canManageIncidents() ? 'whatsapp' : 'portal';
        $this->selectedIncidentId = $incident->id;
        $this->resetPage();

        session()->flash('status', 'Incident recorded.');
    }

    public function selectIncident(int $incidentId): void
    {
        $incident = IncidentReport::query()->findOrFail($incidentId);
        $this->authorize('view', $incident);

        $this->selectedIncidentId = $incident->id;
        $this->assignedToId = $incident->assigned_to_id;
        $this->actionsTaken = (string) $incident->actions_taken;
        $this->resolution = (string) $incident->resolution;
    }

    public function assign(): void
    {
        $incident = $this->selectedIncident();
        abort_unless($incident instanceof IncidentReport, 404);
        $this->authorize('assign', $incident);

        $data = $this->validate([
            'assignedToId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if ($data['assignedToId'] !== null && ! $this->committeeUsers()->contains('id', (int) $data['assignedToId'])) {
            $this->addError('assignedToId', 'Incidents can only be assigned to committee members.');

            return;
        }

        $incident->update(['assigned_to_id' => $data['assignedToId']]);

        activity('incidents')
            ->causedBy(auth()->user())
            ->performedOn($incident)
            ->withProperties(['assigned_to_id' => $incident->assigned_to_id])
            ->log('incident report assigned');

        if ($incident->assignee) {
            $incident->assignee->notify(new IncidentReportUpdated($incident, 'An incident report has been assigned to you.'));
        }

        session()->flash('status', 'Incident assignment updated.');
    }

    public function saveOutcome(): void
    {
        $incident = $this->selectedIncident();
        abort_unless($incident instanceof IncidentReport, 404);
        $this->authorize('update', $incident);

        $data = $this->validate([
            'actionsTaken' => ['nullable', 'string', 'max:5000'],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);

        $incident->update([
            'actions_taken' => blank($data['actionsTaken']) ? null : trim($data['actionsTaken']),
            'resolution' => blank($data['resolution']) ? null : trim($data['resolution']),
        ]);

        activity('incidents')->causedBy(auth()->user())->performedOn($incident)->log('incident report outcome updated');

        session()->flash('status', 'Incident details updated.');
    }

    public function changeState(string $state): void
    {
        $incident = $this->selectedIncident();
        abort_unless($incident instanceof IncidentReport, 404);

        $stateClass = self::STATE_MAP[$state] ?? null;
        abort_unless($stateClass !== null, 422);

        $stateClass === Closed::class
            ? $this->authorize('close', $incident)
            : $this->authorize('update', $incident);

        $incident->state->transitionTo($stateClass);
        $incident->refresh();

        activity('incidents')
            ->causedBy(auth()->user())
            ->performedOn($incident)
            ->withProperties(['state' => $incident->state::getMorphClass()])
            ->log('incident report state changed');

        if ($incident->reportedBy) {
            $incident->reportedBy->notify(new IncidentReportUpdated($incident, 'Incident '.$incident->reference_number.' is now '.$incident->state->label().'.'));
        }

        session()->flash('status', 'Incident status updated.');
    }

    public function selectedIncident(): ?IncidentReport
    {
        if ($this->selectedIncidentId === null) {
            return null;
        }

        return $this->incidentQuery()
            ->with(['reportedBy', 'capturedBy', 'assignee', 'property', 'attachments', 'activitiesAsSubject.causer'])
            ->find($this->selectedIncidentId);
    }

    public function render(): View
    {
        return view('incidents::livewire.pages.manage-incidents', [
            'categories' => IncidentReport::CATEGORIES,
            'sources' => IncidentReport::SOURCES,
            'severities' => IncidentReport::SEVERITIES,
            'states' => [
                Reported::$name => 'Reported',
                Investigating::$name => 'Investigating',
                Resolved::$name => 'Resolved',
                Closed::$name => 'Closed',
            ],
            'incidents' => $this->incidentQuery()->with(['reportedBy', 'assignee', 'property'])->latest('reported_at')->paginate(12),
            'selectedIncident' => $this->selectedIncident(),
            'staffUsers' => $this->committeeUsers(),
            'properties' => $this->properties(),
        ]);
    }

    private function incidentQuery()
    {
        $query = IncidentReport::query()->visibleTo(auth()->user());

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        if ($this->categoryFilter !== 'all') {
            $query->where('category', $this->categoryFilter);
        }

        return $query->search($this->search);
    }

    private function canManageIncidents(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can('incidents.assign') || $user?->can('incidents.close') || $user?->can('incidents.delete'));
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

    private function properties()
    {
        $query = Property::query()->orderBy('property_number');

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereIn('id', auth()->user()?->linkedPropertyIds() ?? []);
        }

        return $query->get();
    }
}
