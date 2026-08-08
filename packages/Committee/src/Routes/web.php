<?php

use Illuminate\Support\Facades\Route;
use Packages\Committee\Livewire\Pages\CommitteeDirectory;

Route::middleware(['auth'])->prefix('committee')->name('committee.')->group(function (): void {
    Route::get('/', CommitteeDirectory::class)->name('index');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin/committee')
    ->name('admin.committee.')
    ->group(function (): void {
        Route::get('/', CommitteeDirectory::class)->name('index');
    });
