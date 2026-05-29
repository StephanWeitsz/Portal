<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('households')->name('api.households.')->group(function (): void {
    // Module API routes belong here.
});
