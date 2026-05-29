<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('identity')->name('api.identity.')->group(function (): void {
    // Module API routes belong here.
});
