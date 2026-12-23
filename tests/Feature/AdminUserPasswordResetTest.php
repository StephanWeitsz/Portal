<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

it('lets user administrators email a usable reset link without changing the password', function (string $role): void {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate($role, 'web'));
    $user = User::factory()->create();
    $originalPassword = $user->password;

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $user))
        ->assertOk()
        ->assertSee('Send password reset link');

    $this->post(route('admin.users.password-reset', $user), ['email' => $admin->email])
        ->assertRedirect(route('admin.users.edit', $user))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect($user->fresh()->password)->toBe($originalPassword);
    Notification::assertNotSentTo($admin, ResetPassword::class);
    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user): bool {
        auth()->logout();
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'NewUserPassword123!',
            'password_confirmation' => 'NewUserPassword123!',
        ])->assertSessionHasNoErrors();

        expect(Hash::check('NewUserPassword123!', $user->fresh()->password))->toBeTrue();

        return true;
    });
})->with(['super-admin', 'hoa-admin', 'managing-agent']);

it('reports throttled reset requests without emailing again', function (): void {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super-admin', 'web'));
    $user = User::factory()->create();
    $this->actingAs($admin);

    $this->post(route('admin.users.password-reset', $user))->assertSessionHasNoErrors();
    $this->post(route('admin.users.password-reset', $user))
        ->assertRedirect(route('admin.users.edit', $user))
        ->assertSessionHasErrors('password_reset');

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('prevents non administrators from sending reset links', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('admin.users.password-reset', $user))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->post(route('admin.users.password-reset', $user))
        ->assertForbidden();

    Notification::assertNothingSent();
});
