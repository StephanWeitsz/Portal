<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('posts')->name('posts.')->group(function (): void {
    // Module web routes belong here.
});
