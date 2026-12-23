<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
    $this->actingAs($this->admin);
});

it('does not show password fields when creating or editing a user', function (): void {
    $user = User::factory()->create();

    $this->get(route('admin.users.edit', $user))
        ->assertOk()
        ->assertDontSee('name="password"', false)
        ->assertDontSee('name="password_confirmation"', false);

    $this->get(route('admin.users.create'))
        ->assertOk()
        ->assertDontSee('name="password"', false)
        ->assertDontSee('name="password_confirmation"', false);
});

it('updates user details and committee membership without changing the password', function (array $passwordFields): void {
    $user = User::factory()->create();
    $originalPassword = $user->password;
    Role::findOrCreate('committee-member', 'web');

    $this->put(route('admin.users.update', $user), array_merge([
        'name' => 'Updated User',
        'email' => 'updated@example.test',
        'roles' => ['committee-member'],
    ], $passwordFields))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->name)->toBe('Updated User')
        ->and($user->email)->toBe('updated@example.test')
        ->and($user->hasRole('committee-member'))->toBeTrue()
        ->and($user->password)->toBe($originalPassword);
})->with([
    'without password fields' => [[]],
    'with a submitted password' => [['password' => 'ReplacementPassword123!', 'password_confirmation' => 'ReplacementPassword123!']],
    'with an unconfirmed autofilled password' => [['password' => 'autofilled']],
]);
