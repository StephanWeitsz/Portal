<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('compliance')->name('api.compliance.')->group(function (): void {
    // Module API routes belong here.
});
