<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\Telescope;

class TelescopeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The portal's global Gate::before grants every ability to every super-admin.
        // Check the designated account directly, including on local installations.
        Telescope::auth(function (Request $request): bool {
            $user = $request->user();
            $email = config('telescope.admin_email');

            return config('telescope.enabled')
                && filled($email)
                && $user?->access_status === 'approved'
                && $user->email === $email
                && $user->hasRole('super-admin');
        });
    }
}
