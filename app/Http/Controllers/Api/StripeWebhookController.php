<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    #[OA\Post(
        path: '/stripe/webhook',
        summary: 'Webhook de Stripe para actualizar el estado de los pagos automáticamente',
        tags: ['Orders'],
        responses: [
            new OA\Response(response: 200, description: 'Evento procesado'),
            new OA\Response(response: 400, description: 'Firma de webhook inválida'),
        ]
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret
            );
        } catch (UnexpectedValueException|SignatureVerificationException $e) {
            return response()->json(['message' => 'Invalid webhook payload or signature.'], 400);
        }

        /** @var PaymentIntent $intent */
        $intent = $event->data->object;

        if (in_array($event->type, ['payment_intent.succeeded', 'payment_intent.payment_failed', 'payment_intent.canceled'], true)) {
            $payment = Payment::where('stripe_payment_intent_id', $intent->id)->first();

            if ($payment) {
                $order = Order::find($payment->order_id);

                $payment->update([
                    'status' => $intent->status,
                    'stripe_charge_id' => $intent->latest_charge,
                    'paid_at' => $intent->status === 'succeeded' ? now() : null,
                ]);

                $order?->update([
                    'status' => match ($intent->status) {
                        'succeeded' => Order::STATUS_PAID,
                        'canceled' => Order::STATUS_CANCELLED,
                        default => 'failed' === $event->type ? Order::STATUS_FAILED : $order->status,
                    },
                ]);
            }
        }

        return response()->json(['received' => true]);
    }
}
