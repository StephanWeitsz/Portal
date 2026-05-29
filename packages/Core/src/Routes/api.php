<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('core')->name('api.core.')->group(function (): void {
    // Module API routes belong here.
});
