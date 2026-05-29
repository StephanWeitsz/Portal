<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('posts')->name('api.posts.')->group(function (): void {
    // Module API routes belong here.
});
