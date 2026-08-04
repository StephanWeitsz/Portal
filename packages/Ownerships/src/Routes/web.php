<?php

use Illuminate\Support\Facades\Route;
use Packages\Ownerships\Livewire\Pages\OwnershipDirectory;

Route::middleware(['web', 'auth'])->prefix('ownerships')->name('ownerships.')->group(function (): void {
    Route::get('/', OwnershipDirectory::class)->name('index');
});

Route::middleware(['web', 'auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin/ownerships')
    ->name('admin.ownerships.')
    ->group(function (): void {
        Route::get('/', OwnershipDirectory::class)->name('index');
    });
