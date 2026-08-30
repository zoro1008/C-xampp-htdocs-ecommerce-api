<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

class OrderController extends Controller
{
    private function stripe(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    #[OA\Get(
        path: '/orders',
        summary: 'Historial de compras del usuario autenticado',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        responses: [
            new OA\Response(response: 200, description: 'Listado de órdenes del usuario'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with(['items', 'payment'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json($orders);
    }

    #[OA\Post(
        path: '/orders',
        summary: 'Crear una orden de compra y una intención de pago en Stripe',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['items'],
                properties: [
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'product_id', type: 'integer', example: 1),
                                new OA\Property(property: 'quantity', type: 'integer', example: 2),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Orden creada junto con el client_secret de Stripe'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 422, description: 'Error de validación o stock insuficiente'),
        ]
    )]
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $items = collect($request->validated('items'));

        $order = DB::transaction(function () use ($items, $request) {
            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $order = Order::create([
                'user_id' => $request->user()->id,
                'status' => Order::STATUS_PENDING,
                'total' => 0,
                'currency' => 'usd',
            ]);

            $total = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for product '{$product->name}'."],
                    ]);
                }

                $subtotal = bcmul((string) $product->price, (string) $item['quantity'], 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock', $item['quantity']);
                $total = bcadd((string) $total, $subtotal, 2);
            }

            $order->update(['total' => $total]);

            return $order;
        });

        try {
            /** @var PaymentIntent $intent */
            $intent = $this->stripe()->paymentIntents->create([
                'amount' => (int) round(((float) $order->total) * 100),
                'currency' => $order->currency,
                'automatic_payment_methods' => ['enabled' => true],
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'user_id' => (string) $order->user_id,
                ],
            ]);

            $order->payment()->create([
                'stripe_payment_intent_id' => $intent->id,
                'amount' => $order->total,
                'currency' => $order->currency,
                'status' => $intent->status,
            ]);

            return response()->json([
                'order' => $order->load(['items', 'payment']),
                'client_secret' => $intent->client_secret,
            ], 201);
        } catch (ApiErrorException $e) {
            $order->update(['status' => Order::STATUS_FAILED]);

            return response()->json([
                'message' => 'Could not initialize payment with Stripe.',
                'error' => $e->getMessage(),
                'order' => $order->load('items'),
            ], 502);
        }
    }

    #[OA\Get(
        path: '/orders/{order}',
        summary: 'Ver el detalle de una orden propia',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detalle de la orden'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 403, description: 'La orden no pertenece al usuario'),
            new OA\Response(response: 404, description: 'Orden no encontrada'),
        ]
    )]
    public function show(Request $request, Order $order): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403, 'This order does not belong to you.');

        return response()->json($order->load(['items.product', 'payment']));
    }

    #[OA\Post(
        path: '/orders/{order}/confirm-payment',
        summary: 'Sincronizar el estado del pago de una orden con Stripe',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Estado del pago sincronizado'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 403, description: 'La orden no pertenece al usuario'),
            new OA\Response(response: 404, description: 'Orden o pago no encontrado'),
        ]
    )]
    public function confirmPayment(Request $request, Order $order): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403, 'This order does not belong to you.');

        $payment = $order->payment;
        abort_if(! $payment, 404, 'This order has no associated payment.');

        try {
            $intent = $this->stripe()->paymentIntents->retrieve($payment->stripe_payment_intent_id);
        } catch (ApiErrorException $e) {
            return response()->json(['message' => 'Could not reach Stripe.', 'error' => $e->getMessage()], 502);
        }

        $this->applyPaymentIntentStatus($payment, $order, $intent);

        return response()->json($order->load(['items', 'payment']));
    }

    public function applyPaymentIntentStatus(Payment $payment, Order $order, PaymentIntent $intent): void
    {
        $payment->update([
            'status' => $intent->status,
            'stripe_charge_id' => $intent->latest_charge,
            'paid_at' => $intent->status === 'succeeded' ? now() : null,
        ]);

        $order->update([
            'status' => match ($intent->status) {
                'succeeded' => Order::STATUS_PAID,
                'canceled' => Order::STATUS_CANCELLED,
                default => $order->status,
            },
        ]);
    }
}
