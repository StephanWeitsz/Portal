<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('audit')->name('api.audit.')->group(function (): void {
    // Module API routes belong here.
});
