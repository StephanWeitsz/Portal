<?php

use Illuminate\Support\Facades\Route;
use Packages\Rules\Http\Controllers\HoaRulesPdfController;
use Packages\Rules\Livewire\Pages\ManageHoaRules;

Route::middleware(['web', 'auth', 'verified'])->prefix('rules')->name('rules.')->group(function (): void {
    Route::livewire('/', ManageHoaRules::class)->name('index');
    Route::get('/pdf', HoaRulesPdfController::class)->name('pdf');
});
