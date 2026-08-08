<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

function adminUserSearchActor(): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate('super-admin', 'web');

    $user->assignRole($role);

    return $user;
}

it('searches admin users by name email and role', function (): void {
    $admin = adminUserSearchActor();
    $committeeRole = Role::findOrCreate('committee-member', 'web');
    $residentRole = Role::findOrCreate('resident', 'web');

    $alice = User::factory()->create(['name' => 'Alice Portfolio', 'email' => 'alice@example.test']);
    $bob = User::factory()->create(['name' => 'Bob Resident', 'email' => 'bob@example.test']);
    $claire = User::factory()->create(['name' => 'Claire Contact', 'email' => 'claire.committee@example.test']);

    $alice->assignRole($committeeRole);
    $bob->assignRole($residentRole);
    $claire->assignRole($residentRole);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'committee']))
        ->assertOk()
        ->assertSee('Alice Portfolio')
        ->assertSee('claire.committee@example.test')
        ->assertDontSee('Bob Resident');
});
