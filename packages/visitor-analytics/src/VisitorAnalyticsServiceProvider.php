<?php

namespace Universal\VisitorAnalytics;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Universal\VisitorAnalytics\Console\Commands\PruneVisitorAnalytics;

class VisitorAnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/visitor-analytics.php', 'visitor-analytics');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'visitor-analytics');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneVisitorAnalytics::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/visitor-analytics.php' => config_path('visitor-analytics.php'),
            ], 'visitor-analytics-config');

            $this->callAfterResolving(Schedule::class, function ($schedule): void {
                $schedule->command('visitor-analytics:prune')->dailyAt('02:15')->withoutOverlapping();
            });
        }
    }
}
