<?php

use Illuminate\Support\Facades\Route;
use Packages\Ownerships\Livewire\Pages\OwnershipDirectory;

Route::middleware(['web', 'auth'])->prefix('ownerships')->name('ownerships.')->group(function (): void {
    Route::get('/', OwnershipDirectory::class)->name('index');
});
