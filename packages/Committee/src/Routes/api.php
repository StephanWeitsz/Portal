<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('committee')->name('api.committee.')->group(function (): void {
    // Module API routes belong here.
});
