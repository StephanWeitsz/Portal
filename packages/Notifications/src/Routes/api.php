<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('notifications')->name('api.notifications.')->group(function (): void {
    // Module API routes belong here.
});
