<?php

use Illuminate\Support\Facades\Route;
use Universal\VisitorAnalytics\Http\Controllers\AnalyticsDashboardController;
use Universal\VisitorAnalytics\Http\Controllers\VisitorActivityController;

Route::middleware(config('visitor-analytics.admin_middleware', ['web', 'auth']))
    ->prefix(config('visitor-analytics.admin_prefix', 'admin/analytics'))
    ->name('visitor-analytics.')
    ->group(function (): void {
        Route::get('/', AnalyticsDashboardController::class)->name('dashboard');
        Route::get('/visitors/{visitorSession}', VisitorActivityController::class)->name('visitors.show');
        Route::post('/reset', [AnalyticsDashboardController::class, 'reset'])->name('reset');
    });
