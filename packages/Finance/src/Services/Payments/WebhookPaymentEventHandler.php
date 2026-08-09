<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentWebhookEvent;
use Throwable;

class WebhookPaymentEventHandler
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function handle(PaymentWebhookEvent $event): void
    {
        try {
            $payload = $event->payload;
            $payment = $this->findPayment($payload);

            if ($payment === null) {
                $event->forceFill([
                    'status' => 'ignored',
                    'processed_at' => now(),
                    'error' => 'No matching payment found.',
                ])->save();

                return;
            }

            $type = $event->event_type;

            if (str_contains($type, 'failed')) {
                $this->payments->markFailed(
                    $payment,
                    $payload['failure_code'] ?? null,
                    $payload['failure_message'] ?? null,
                    ['webhook_event_id' => $event->id],
                );
            } elseif (str_contains($type, 'reversed')) {
                $payment->forceFill([
                    'status' => Payment::STATUS_REVERSED,
                    'reversed_at' => now(),
                    'metadata' => array_replace($payment->metadata ?: [], ['webhook_event_id' => $event->id]),
                ])->save();
            } else {
                $this->payments->markPaid(
                    $payment,
                    $payload['external_reference'] ?? $payload['payment_reference'] ?? null,
                    ['webhook_event_id' => $event->id],
                );
            }

            $event->forceFill(['status' => 'processed', 'processed_at' => now(), 'error' => null])->save();
        } catch (Throwable $exception) {
            $event->forceFill(['status' => 'failed', 'error' => $exception->getMessage()])->save();

            throw $exception;
        }
    }

    private function findPayment(array $payload): ?Payment
    {
        return Payment::query()
            ->where('reference', $payload['payment_reference'] ?? $payload['reference'] ?? null)
            ->orWhere('external_reference', $payload['external_reference'] ?? null)
            ->first();
    }
}
