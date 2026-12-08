<?php

namespace App\Http\Controllers\Webhooks;

use App\Models\StripeWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;
use Stripe\Webhook;

class StripeWebhookController extends CashierWebhookController
{
    public function handleWebhook(Request $request): Response
    {
        $payload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                (string) config('cashier.webhook.secret')
            );
        } catch (\Throwable $e) {
            return response('Invalid signature', 400);
        }

        StripeWebhookEvent::firstOrCreate(
            ['stripe_event_id' => $event->id],
            ['event_type' => $event->type, 'processing_status' => 'pending', 'payload' => $event->toArray()]
        );

        return parent::handleWebhook($request);
    }
}
