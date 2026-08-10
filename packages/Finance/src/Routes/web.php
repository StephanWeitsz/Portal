<?php

use Illuminate\Support\Facades\Route;
use Packages\Finance\Http\Controllers\BillingPaymentProofController;
use Packages\Finance\Livewire\Pages\ManageFinancials;

Route::middleware(['web', 'auth', 'verified'])
    ->prefix('finance')
    ->name('finance.')
    ->group(function (): void {
        Route::get('payments/{payment}/proof', BillingPaymentProofController::class)->name('payments.proof');
        Route::get('/', ManageFinancials::class)->name('index');
});
