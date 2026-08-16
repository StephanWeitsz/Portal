<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Packages\Incidents\Livewire\Pages\ManageIncidents;
use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Investigating;
use Packages\Incidents\States\Reported;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function incidentUserWithPermissions(array $permissions): User
{
    $guard = 'web';

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, $guard);
    }

    $role = Role::findOrCreate('incident-test-'.str()->random(8), $guard);
    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('lets residents record and track their own incident reports', function (): void {
    Notification::fake();

    $resident = incidentUserWithPermissions(['incidents.view', 'incidents.create', 'incidents.update']);
    incidentUserWithPermissions(['incidents.view', 'incidents.update', 'incidents.assign', 'incidents.close']);

    Livewire::actingAs($resident)
        ->test(ManageIncidents::class)
        ->set('category', 'security')
        ->set('severity', 'high')
        ->set('title', 'Gate tailgating')
        ->set('description', 'A vehicle followed another resident through the gate.')
        ->set('location', 'Main gate')
        ->call('create')
        ->assertHasNoErrors()
        ->assertSee('Gate tailgating');

    $incident = IncidentReport::query()->firstOrFail();

    expect($incident->reported_by_id)->toBe($resident->id)
        ->and($incident->source)->toBe('portal')
        ->and($incident->state)->toBeInstanceOf(Reported::class)
        ->and($incident->reference_number)->toStartWith('INC-');
});

it('lets staff capture whatsapp incidents and manage the register', function (): void {
    Notification::fake();

    $staff = incidentUserWithPermissions(['incidents.view', 'incidents.create', 'incidents.update', 'incidents.assign', 'incidents.close']);
    $assignee = incidentUserWithPermissions(['incidents.view', 'incidents.update', 'incidents.assign', 'incidents.close']);
    Role::findOrCreate('committee-member', 'web');
    $assignee->assignRole('committee-member');

    Livewire::actingAs($staff)
        ->test(ManageIncidents::class)
        ->set('source', 'whatsapp')
        ->set('reporterName', 'Security Guard')
        ->set('reporterContact', '+27 82 000 0000')
        ->set('category', 'access_control')
        ->set('severity', 'medium')
        ->set('title', 'Visitor access dispute')
        ->set('description', 'Visitor was denied entry and resident disputed the record.')
        ->call('create')
        ->assertHasNoErrors();

    $incident = IncidentReport::query()->firstOrFail();

    Livewire::actingAs($staff)
        ->test(ManageIncidents::class)
        ->call('selectIncident', $incident->id)
        ->set('assignedToId', $assignee->id)
        ->call('assign')
        ->set('actionsTaken', 'Reviewed access log and contacted guard.')
        ->call('saveOutcome')
        ->call('changeState', 'investigating')
        ->assertHasNoErrors();

    $incident->refresh();

    expect($incident->source)->toBe('whatsapp')
        ->and($incident->reporter_name)->toBe('Security Guard')
        ->and($incident->assigned_to_id)->toBe($assignee->id)
        ->and($incident->actions_taken)->toBe('Reviewed access log and contacted guard.')
        ->and($incident->state)->toBeInstanceOf(Investigating::class);
});

it('prevents assigning incidents to non committee users', function (): void {
    $staff = incidentUserWithPermissions(['incidents.view', 'incidents.update', 'incidents.assign']);
    $nonCommittee = incidentUserWithPermissions(['incidents.view', 'incidents.update']);

    $incident = IncidentReport::query()->create([
        'reported_by_id' => $staff->id,
        'captured_by_id' => $staff->id,
        'category' => 'maintenance',
        'source' => 'portal',
        'severity' => 'low',
        'state' => Reported::$name,
        'title' => 'Broken gate light',
        'description' => 'Light is out.',
        'reported_at' => now(),
        'reference_number' => 'INC-2026-00002',
    ]);

    Livewire::actingAs($staff)
        ->test(ManageIncidents::class)
        ->call('selectIncident', $incident->id)
        ->set('assignedToId', $nonCommittee->id)
        ->call('assign')
        ->assertHasErrors('assignedToId');

    expect($incident->refresh()->assigned_to_id)->toBeNull();
});

it('exports the incident register for staff reporting', function (): void {
    $staff = incidentUserWithPermissions(['incidents.view', 'incidents.update', 'incidents.close']);

    IncidentReport::query()->create([
        'reported_by_id' => $staff->id,
        'captured_by_id' => $staff->id,
        'category' => 'maintenance',
        'source' => 'phone',
        'severity' => 'low',
        'state' => Reported::$name,
        'title' => 'Broken light',
        'description' => 'A common-area light was reported broken.',
        'reported_at' => now(),
        'reference_number' => 'INC-2026-00001',
    ]);

    $this->actingAs($staff)
        ->get(route('incidents.export'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
