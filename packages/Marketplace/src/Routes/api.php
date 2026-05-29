<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('marketplace')->name('api.marketplace.')->group(function (): void {
    // Module API routes belong here.
});
