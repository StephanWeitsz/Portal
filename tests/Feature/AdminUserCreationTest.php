<?php

use App\Models\User;
use App\Notifications\WelcomeUser;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super-admin', 'web'));
    $this->actingAs($admin);
});

it('creates a user and emails a usable password setup link', function (array $passwordFields): void {
    Notification::fake();
    Role::findOrCreate('committee-member', 'web');

    $this->post(route('admin.users.store'), array_merge([
        'name' => 'New User',
        'email' => 'new@example.test',
        'roles' => ['committee-member'],
    ], $passwordFields))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status');

    $user = User::where('email', 'new@example.test')->sole();
    expect($user->hasRole('committee-member'))->toBeTrue()
        ->and(Hash::check('AdminPassword123!', $user->password))->toBeFalse();

    Notification::assertNotSentTo($user, ResetPassword::class);
    Notification::assertSentTo($user, WelcomeUser::class, function ($notification) use ($user): bool {
        $mail = $notification->toMail($user);
        expect($mail->subject)->toBe('Welcome to '.config('app.name'))
            ->and($mail->actionText)->toBe('Set password')
            ->and($mail->actionUrl)->toBe(route('password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
                'setup' => 1,
            ]));
        $renderedMail = (string) $mail->render();
        expect($renderedMail)->toContain('Welcome', 'Set password')
            ->not->toContain('Reset Password', 'reset request');

        auth()->logout();
        $this->get($mail->actionUrl)
            ->assertOk()
            ->assertSee('Set password')
            ->assertDontSee('Reset password');

        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'UserChosenPassword123!',
            'password_confirmation' => 'UserChosenPassword123!',
        ])->assertSessionHasNoErrors();

        expect(Hash::check('UserChosenPassword123!', $user->fresh()->password))->toBeTrue();

        return true;
    });
})->with([
    'no admin password' => [[]],
    'ignores submitted password' => [['password' => 'AdminPassword123!']],
]);

it('keeps the created user available for resending when email delivery fails', function (): void {
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Mail delivery failed'));

    $response = $this->post(route('admin.users.store'), [
        'name' => 'New User',
        'email' => 'new@example.test',
    ]);

    $user = User::where('email', 'new@example.test')->sole();
    $response->assertRedirect(route('admin.users.edit', $user))
        ->assertSessionHasErrors('password_reset');
});

it('reports broker failures after creating the user', function (): void {
    Password::shouldReceive('broker')->once()->andReturnSelf();
    Password::shouldReceive('sendResetLink')->once()->andReturn(Password::RESET_THROTTLED);

    $response = $this->post(route('admin.users.store'), [
        'name' => 'New User',
        'email' => 'new@example.test',
    ]);

    $user = User::where('email', 'new@example.test')->sole();
    $response->assertRedirect(route('admin.users.edit', $user))
        ->assertSessionHasErrors('password_reset');
});
