<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('events')->name('api.events.')->group(function (): void {
    // Module API routes belong here.
});
