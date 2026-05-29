<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('properties')->name('api.properties.')->group(function (): void {
    // Module API routes belong here.
});
