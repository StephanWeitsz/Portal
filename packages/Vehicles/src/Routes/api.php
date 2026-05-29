<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('vehicles')->name('api.vehicles.')->group(function (): void {
    // Module API routes belong here.
});
