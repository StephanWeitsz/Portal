<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Queries\Livewire\Pages\ManageTickets;
use Packages\Queries\Models\QueryTicket;
use Packages\Queries\States\Open;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function queryUserWithPermissions(array $permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role = Role::findOrCreate('query-test-'.str()->random(8), 'web');
    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('prevents assigning query tickets to non committee users', function (): void {
    $staff = queryUserWithPermissions(['queries.view', 'queries.update', 'queries.assign']);
    $resident = queryUserWithPermissions(['queries.view', 'queries.create']);
    $nonCommittee = queryUserWithPermissions(['queries.view', 'queries.update']);

    $ticket = QueryTicket::query()->create([
        'resident_id' => $resident->id,
        'category' => 'general',
        'subject' => 'Garden query',
        'description' => 'Question about garden access.',
        'state' => Open::$name,
    ]);

    Livewire::actingAs($staff)
        ->test(ManageTickets::class)
        ->call('selectTicket', $ticket->id)
        ->set('assignedToId', $nonCommittee->id)
        ->call('assign')
        ->assertHasErrors('assignedToId');

    expect($ticket->refresh()->assigned_to_id)->toBeNull();
});
