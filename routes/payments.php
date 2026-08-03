<?php

use App\Http\Controllers\Payments\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/webhook', PaymentWebhookController::class)
    ->name('payments.webhook');
