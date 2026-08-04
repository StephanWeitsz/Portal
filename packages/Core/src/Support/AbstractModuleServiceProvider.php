<?php

namespace Packages\Core\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class AbstractModuleServiceProvider extends ServiceProvider
{
    protected string $moduleName;

    protected string $modulePath;

    public function boot(): void
    {
        $this->loadModuleMigrations();
        $this->loadModuleViews();
        $this->loadModuleRoutes();
    }

    protected function loadModuleMigrations(): void
    {
        $path = $this->modulePath.'/Database/migrations';

        if (is_dir($path)) {
            $this->loadMigrationsFrom($path);
        }
    }

    protected function loadModuleViews(): void
    {
        $path = $this->modulePath.'/resources/views';

        if (is_dir($path)) {
            $this->loadViewsFrom($path, str($this->moduleName)->kebab()->toString());
        }
    }

    protected function loadModuleRoutes(): void
    {
        $webRoutes = $this->routePath('web.php');
        $apiRoutes = $this->routePath('api.php');

        if ($webRoutes !== null) {
            Route::middleware('web')->group($webRoutes);
        }

        if ($apiRoutes !== null) {
            Route::prefix('api/v1')
                ->middleware('api')
                ->group($apiRoutes);
        }
    }

    protected function routePath(string $file): ?string
    {
        foreach (['Routes', 'routes'] as $directory) {
            $path = $this->modulePath.'/'.$directory.'/'.$file;

            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}