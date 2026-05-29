<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('documents')->name('api.documents.')->group(function (): void {
    // Module API routes belong here.
});
