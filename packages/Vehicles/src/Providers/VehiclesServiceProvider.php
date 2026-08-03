<?php

namespace Packages\Vehicles\Providers;

use App\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Vehicles\Contracts\VehiclesServiceContract;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\Policies\VehicleTagApplicationPolicy;
use Packages\Vehicles\Services\VehiclesService;

class VehiclesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Vehicles';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(VehiclesServiceContract::class, VehiclesService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(VehicleTagApplication::class, VehicleTagApplicationPolicy::class);
    }
}
