<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('queries')->name('api.queries.')->group(function (): void {
    // Module API routes belong here.
});
