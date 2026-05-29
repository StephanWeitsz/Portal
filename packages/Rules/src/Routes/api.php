<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('rules')->name('api.rules.')->group(function (): void {
    // Module API routes belong here.
});
