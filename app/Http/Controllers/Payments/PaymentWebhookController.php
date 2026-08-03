<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookPaymentEventHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, WebhookPaymentEventHandler $handler): JsonResponse
    {
        $payload = $request->all();
        $signature = $request->header('X-Payment-Signature');

        abort_unless($gateway->verifyWebhook($payload, $signature), 401);

        $event = PaymentWebhookEvent::firstOrCreate(
            [
                'provider' => $payload['provider'] ?? 'manual',
                'event_id' => $payload['id'] ?? $payload['event_id'] ?? null,
            ],
            [
                'event_type' => $payload['type'] ?? $payload['event_type'] ?? 'payment.updated',
                'payload' => $payload,
                'status' => 'pending',
            ],
        );

        if (! $event->wasRecentlyCreated && $event->status === 'processed') {
            return response()->json(['status' => 'already_processed']);
        }

        $handler->handle($event);

        return response()->json(['status' => 'accepted']);
    }
}
