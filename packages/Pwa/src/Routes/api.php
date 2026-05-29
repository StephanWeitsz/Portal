<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('pwa')->name('api.pwa.')->group(function (): void {
    // Module API routes belong here.
});
