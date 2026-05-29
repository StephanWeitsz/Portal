<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('incidents')->name('api.incidents.')->group(function (): void {
    // Module API routes belong here.
});
