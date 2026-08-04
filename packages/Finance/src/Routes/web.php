<?php

use Illuminate\Support\Facades\Route;
use Packages\Finance\Livewire\Pages\ManageFinancials;

Route::middleware(['web', 'auth', 'verified', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('finance')
    ->name('finance.')
    ->group(function (): void {
        Route::get('/', ManageFinancials::class)->name('index');
});
