<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('ownerships')->name('api.ownerships.')->group(function (): void {
    // Module API routes belong here.
});
