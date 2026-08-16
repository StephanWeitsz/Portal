<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Packages\Events\Livewire\Pages\ManageEvents;
use Packages\Events\Models\CommunityEvent;
use Packages\Events\Models\CommunityEventRsvp;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function eventUserWithPermissions(array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role = Role::findOrCreate('event-test-'.str()->random(8), 'web');
    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('records not attending and proxy rsvp responses', function (): void {
    Notification::fake();

    $resident = eventUserWithPermissions(['events.view']);
    $organiser = eventUserWithPermissions(['events.view', 'events.create', 'events.update']);

    $event = CommunityEvent::query()->create([
        'created_by_id' => $organiser->id,
        'updated_by_id' => $organiser->id,
        'title' => 'AGM',
        'starts_at' => now()->addWeek(),
        'proxy_voting_enabled' => true,
        'is_published' => true,
        'published_at' => now(),
    ]);

    Livewire::actingAs($resident)
        ->test(ManageEvents::class, ['event' => $event->id])
        ->set('selectedEventId', $event->id)
        ->set('rsvpStatus', CommunityEventRsvp::STATUS_NOT_ATTENDING)
        ->call('rsvp')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('community_event_rsvps', [
        'community_event_id' => $event->id,
        'resident_id' => $resident->id,
        'status' => CommunityEventRsvp::STATUS_NOT_ATTENDING,
    ]);

    Livewire::actingAs($resident)
        ->test(ManageEvents::class, ['event' => $event->id])
        ->set('selectedEventId', $event->id)
        ->set('rsvpStatus', CommunityEventRsvp::STATUS_PROXY)
        ->set('proxyName', 'Trusted Neighbour')
        ->set('proxyContact', 'proxy@example.test')
        ->call('rsvp')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('community_event_rsvps', [
        'community_event_id' => $event->id,
        'resident_id' => $resident->id,
        'status' => CommunityEventRsvp::STATUS_PROXY,
        'proxy_name' => 'Trusted Neighbour',
    ]);
});

it('downloads published events as an ics calendar file', function (): void {
    $resident = eventUserWithPermissions(['events.view']);
    $organiser = eventUserWithPermissions(['events.view', 'events.create', 'events.update']);

    CommunityEvent::query()->create([
        'created_by_id' => $organiser->id,
        'updated_by_id' => $organiser->id,
        'title' => 'Community Braai',
        'description' => 'Bring chairs.',
        'location' => 'Clubhouse',
        'starts_at' => now()->addWeek()->setTime(18, 0),
        'ends_at' => now()->addWeek()->setTime(20, 0),
        'is_published' => true,
        'published_at' => now(),
    ]);

    CommunityEvent::query()->create([
        'created_by_id' => $organiser->id,
        'updated_by_id' => $organiser->id,
        'title' => 'Draft meeting',
        'starts_at' => now()->addWeeks(2),
        'is_published' => false,
    ]);

    $this->actingAs($resident)
        ->get(route('events.calendar.ics'))
        ->assertOk()
        ->assertHeader('content-type', 'text/calendar; charset=UTF-8')
        ->assertSee('BEGIN:VCALENDAR', false)
        ->assertSee('SUMMARY:Community Braai', false)
        ->assertDontSee('Draft meeting', false);
});
