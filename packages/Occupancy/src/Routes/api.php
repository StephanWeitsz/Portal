<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('occupancy')->name('api.occupancy.')->group(function (): void {
    // Module API routes belong here.
});
