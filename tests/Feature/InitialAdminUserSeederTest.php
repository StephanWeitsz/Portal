<?php

use App\Models\User;
use Database\Seeders\InitialAdminUserSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds an initial verified super admin user with all configured permissions', function () {
    config(['rbac.role_permissions.super-admin' => ['*']]);
    putenv('INITIAL_ADMIN_NAME=Portal Owner');
    putenv('INITIAL_ADMIN_EMAIL=owner@example.test');
    putenv('INITIAL_ADMIN_PASSWORD=local-secret-password');
    $_ENV['INITIAL_ADMIN_NAME'] = 'Portal Owner';
    $_ENV['INITIAL_ADMIN_EMAIL'] = 'owner@example.test';
    $_ENV['INITIAL_ADMIN_PASSWORD'] = 'local-secret-password';

    $this->seed(InitialAdminUserSeeder::class);

    $admin = User::where('email', 'owner@example.test')->firstOrFail();

    expect($admin->name)->toBe('Portal Owner')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('local-secret-password', $admin->password))->toBeTrue()
        ->and($admin->hasRole('super-admin'))->toBeTrue();

    foreach (config('rbac.permissions', []) as $permission) {
        expect($admin->can($permission))->toBeTrue();
    }
});
