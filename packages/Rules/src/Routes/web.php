<?php

use Illuminate\Support\Facades\Route;
use Packages\Rules\Http\Controllers\HoaRulesPdfController;
use Packages\Rules\Livewire\Pages\ManageHoaRules;
use Packages\Rules\Livewire\Pages\ViewHoaRules;

Route::middleware(['web', 'auth', 'verified'])->prefix('rules')->name('rules.')->group(function (): void {
    Route::livewire('/', ViewHoaRules::class)->name('index');
    Route::get('/pdf', HoaRulesPdfController::class)->name('pdf');
});

Route::middleware(['web', 'auth', 'verified', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::livewire('/rules', ManageHoaRules::class)->name('rules.index');
    });
