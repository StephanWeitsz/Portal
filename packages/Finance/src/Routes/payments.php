<?php

use Packages\Finance\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/webhook', PaymentWebhookController::class)
    ->name('payments.webhook');
