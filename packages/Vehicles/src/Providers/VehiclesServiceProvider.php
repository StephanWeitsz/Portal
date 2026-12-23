<?php

namespace Packages\Vehicles\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Vehicles\Console\Commands\ImportVehicles;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\Policies\VehicleTagApplicationPolicy;

class VehiclesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Vehicles';

    protected string $modulePath = __DIR__.'/..';

    public function boot(): void
    {
        parent::boot();

        Gate::policy(VehicleTagApplication::class, VehicleTagApplicationPolicy::class);

        // The web CSV importer also invokes this command via Artisan::call.
        $this->commands([
            ImportVehicles::class,
        ]);
    }
}
