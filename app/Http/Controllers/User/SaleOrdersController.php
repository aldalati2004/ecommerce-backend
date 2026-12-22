<?php

namespace App\Http\Controllers\User;

use App\Domain\Currency\CurrencyConverter;
use App\Domain\Orders\CancelOrder;
use App\Domain\Orders\CheckoutCartReview;
use App\Domain\Orders\CheckoutTotals;
use App\Domain\Orders\ManageOrderReturns;
use App\Domain\Orders\OrderAddressSnapshot;
use App\Domain\Orders\OrderNotifications;
use App\Domain\Payments\ShamCashCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaleOrder\StoreSaleOrder;
use App\Models\Address;
use App\Models\Cart;
use App\Models\inventory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use App\Support\StoreContext;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class SaleOrdersController extends Controller
{
    public function __construct(private readonly OrderNotifications $notifications) {}

    #[OA\Get(path: '/api/checkout/quote', summary: 'Review the current total including shipping', operationId: 'quoteCheckout', security: [['Bearer' => []]], tags: ['User - Orders'])]
    #[OA\Parameter(name: 'shipping_method_id', in: 'query', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'address_id', in: 'query', required: false, description: 'Include the customer delivery address to receive reviewed_address and address_token. Omit for a totals-only quote.', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(ref: '#/components/parameters/X-Currency')]
    #[OA\Response(response: 200, description: 'Checkout total and shipping amount as decimal strings', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserSaleOrdersQuote'))]
    #[OA\Response(response: 422, description: 'Empty cart, invalid address or shipping method, unavailable items, or non-positive total after conversion and rounding.', content: new OA\JsonContent(ref: '#/components/schemas/CheckoutValidation'))]
    public function quote(Request $request, CheckoutTotals $totals, CurrencyConverter $converter)
    {
        $data = $request->validate([
            'address_id' => ['sometimes', 'required', 'integer'],
            'shipping_method_id' => ['required', 'integer', StoreContext::exists('shipping_methods')->whereNull('deleted_at')],
        ]);
        $cart = $request->user()->cart()->with('cartitems')->first();
        if ($cart) {
            CheckoutCartReview::loadCatalog($cart);
        }
        $this->validateCart($cart);
        $shipping = ShippingMethods::findOrFail($data['shipping_method_id']);

        $currency = $converter->current();
        $quote = $totals->calculate($cart, $shipping, $currency);
        $quote['cart_token'] = CheckoutCartReview::token($cart, $currency);
        if (isset($data['address_id'])) {
            $address = $request->user()->address()->find($data['address_id']);
            if (! $address) {
                throw ValidationException::withMessages(['address_id' => __('cart.checkout_address_changed')]);
            }
            $quote['reviewed_address'] = OrderAddressSnapshot::deliveryFields($address);
            $quote['address_token'] = OrderAddressSnapshot::reviewToken($address);
        }

        return response()->json($quote)
            ->header('Cache-Control', 'private, no-store');
    }

    #[OA\Get(
        path: '/api/my-orders',
        description: 'List my orders',
        summary: 'List my orders',
        security: [['Bearer' => []]],
        tags: ['User - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserSaleOrdersIndex'))]
    public function index()
    {
        $saleOrders = SaleOrders::where('user_id', Auth::id())->with('shipment')->get();

        return response()->json($saleOrders, 200);
    }

    #[OA\Get(
        path: '/api/my-orders/{id}',
        description: 'Get one of my orders with items, payment and invoice. 404 if the order belongs to another user.',
        summary: 'Get my order',
        security: [['Bearer' => []]],
        tags: ['User - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserSaleOrdersShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $order = SaleOrders::where('user_id', Auth::id())
            ->with([
                'sale_order_items',
                'payment.paymentMethod',
                'invoice' => fn ($query) => $query->visibleToCustomer(),
                'shippingMethod',
                'shipment',
                'returns',
            ])
            ->findOrFail($id);

        $order->setAttribute('shipment_status', $order->shipmentStatus());
        $order->setAttribute('can_cancel', $order->canCancel());
        $order->setAttribute('can_return', $order->canRequestReturn());

        return response()->json($order->withHistoricalAddress(), 200);
    }

    #[OA\Patch(path: '/api/my-orders/{id}/cancel', summary: 'Cancel my pending order before shipment', operationId: 'cancelMyOrder', security: [['Bearer' => []]], tags: ['User - Orders'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Order cancelled and reserved inventory released', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserSaleOrdersCancel'))]
    #[OA\Response(response: 404, description: 'Order not found for this customer')]
    #[OA\Response(response: 422, description: 'Cancellation is unavailable or required inventory is missing. No changes are committed.', content: new OA\JsonContent(ref: '#/components/schemas/OrderCancellationValidation'))]
    public function cancel(Request $request, int $id, CancelOrder $cancellation)
    {
        return $cancellation->cancel($id, $request->user()->id);
    }

    #[OA\Post(path: '/api/my-orders/{id}/returns', summary: 'Request a return for units of a delivered item', operationId: 'requestOrderReturn', security: [['Bearer' => []]], tags: ['User - Orders'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['sale_order_item_id', 'quantity', 'reason'], properties: [
            new OA\Property(property: 'sale_order_item_id', type: 'integer'),
            new OA\Property(property: 'quantity', type: 'integer', minimum: 1),
            new OA\Property(property: 'reason', type: 'string', example: 'Wrong size'),
        ])),
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: 'Return requested', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserSaleOrdersRequestReturn'))]
    #[OA\Response(response: 404, description: 'Order or item not found for this customer')]
    #[OA\Response(response: 422, description: 'Order is ineligible or the quantity exceeds eligible units')]
    public function requestReturn(Request $request, int $id, ManageOrderReturns $returns)
    {
        $data = $request->validate([
            'sale_order_item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return response()->json($returns->request($id, $request->user()->id, $data), 201);
    }

    #[OA\Post(
        path: '/api/saleOrder',
        description: 'Create an order and pending payment from the cart. Sham Cash accepts USD and SYP only. Its invoice is issued after the merchant or provider verifies the transfer.',
        summary: 'Checkout',
        operationId: 'checkoutOrder',
        security: [['Bearer' => []]],
        tags: ['User - Orders'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/X-Currency')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['address_id', 'shipping_method_id'],
                properties: [
                    new OA\Property(property: 'address_id', type: 'integer', example: 1),
                    new OA\Property(property: 'expected_address_token', type: 'string', pattern: '^[a-f0-9]{64}$', description: 'Pass address_token from the quote. A changed address returns 422. Legacy requests without this field do not check reviewed address contents.'),
                    new OA\Property(property: 'expected_cart_token', type: 'string', pattern: '^[a-f0-9]{64}$', description: 'Pass the quote cart_token only if it matches GET /api/Cartuser data.cart_token. A changed cart returns 422 errors.expected_cart_token. Reload the cart and review again. Legacy clients omitting this field have no reviewed-line protection.'),
                    new OA\Property(property: 'shipping_method_id', type: 'integer', example: 1),
                    new OA\Property(property: 'payment_method_id', type: 'integer', example: 1, nullable: true, description: 'Choose an active ID returned by GET /api/paymeth. If omitted, checkout uses PAYMENT_METHOD_ID when configured, or the first active method when no default is configured.'),
                    new OA\Property(property: 'expected_total', type: 'string', example: '42.50', description: 'Send this with expected_currency to reject a total that has changed since GET /api/checkout/quote.'),
                    new OA\Property(property: 'expected_currency', type: 'string', example: 'USD'),
                ]
            )
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Order created. The sham_cash field is included when Sham Cash is selected.',
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string', example: 'Order created successfully'),
            new OA\Property(property: 'order', type: 'object'),
            new OA\Property(property: 'sham_cash', ref: '#/components/schemas/ShamCashPayment'),
        ]),
    )]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 422, description: 'Validation or stock error, including a non-positive final total. Review the address again for errors.expected_address_token or errors.address_id.', content: new OA\JsonContent(ref: '#/components/schemas/CheckoutValidation'))]
    public function checkout(StoreSaleOrder $request, CheckoutTotals $totals, CurrencyConverter $converter)
    {
        return $this->placeOrder($request, $totals, $converter);
    }

    #[OA\Post(
        path: '/api/sham-cash/checkout',
        summary: 'Sham Cash checkout',
        description: 'Check out with Sham Cash. Choose USD or SYP. The response includes the order number, QR and exact amount.',
        operationId: 'checkoutShamCash',
        security: [['Bearer' => []]],
        tags: ['Sham-Cash'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(
        name: 'X-Currency',
        in: 'header',
        description: 'Select the Sham Cash payment currency. USD is the default.',
        schema: new OA\Schema(
            type: 'string',
            default: 'USD',
            enum: ShamCashCurrency::SUPPORTED,
            x: ['sham-cash-currency-buttons' => true],
        ),
    )]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['address_id', 'shipping_method_id'],
        properties: [
            new OA\Property(property: 'address_id', type: 'integer', example: 4),
            new OA\Property(property: 'expected_address_token', type: 'string', pattern: '^[a-f0-9]{64}$', description: 'Pass address_token from the quote. A changed address returns 422. Legacy requests without this field do not check reviewed address contents.'),
            new OA\Property(property: 'expected_cart_token', type: 'string', pattern: '^[a-f0-9]{64}$', description: 'Pass the quote cart_token only if it matches GET /api/Cartuser data.cart_token. A changed cart returns 422 errors.expected_cart_token. Reload the cart and review again. Legacy clients omitting this field have no reviewed-line protection.'),
            new OA\Property(property: 'shipping_method_id', type: 'integer', example: 1),
            new OA\Property(property: 'expected_total', type: 'string', example: '150000', description: 'Send this with expected_currency to reject a total that has changed since GET /api/checkout/quote.'),
            new OA\Property(property: 'expected_currency', type: 'string', example: 'SYP'),
        ],
        type: 'object',
    ))]
    #[OA\Response(
        response: 200,
        description: 'Order created and awaiting payment',
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'order', properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'status', type: 'string', example: 'awaiting_payment'),
                new OA\Property(property: 'total', type: 'string', example: '150000'),
                new OA\Property(property: 'currency_code', type: 'string', example: 'SYP'),
            ], type: 'object'),
            new OA\Property(property: 'sham_cash', ref: '#/components/schemas/ShamCashPayment'),
        ], type: 'object'),
    )]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 422, description: 'Unsupported currency, inactive payment method or checkout validation error, including a non-positive final total. Review the address again for errors.expected_address_token or errors.address_id.', content: new OA\JsonContent(ref: '#/components/schemas/CheckoutValidation'))]
    public function checkoutShamCash(StoreSaleOrder $request, CheckoutTotals $totals, CurrencyConverter $converter)
    {
        return $this->placeOrder($request, $totals, $converter, PaymentMethod::SHAM_CASH);
    }

    private function placeOrder(StoreSaleOrder $request, CheckoutTotals $totals, CurrencyConverter $converter, ?string $paymentCode = null)
    {
        [$order, $payment] = DB::transaction(function () use ($request, $totals, $converter, $paymentCode) {
            $user = Auth::user();
            /** @var Cart */
            $cart = Cart::lockForUser($user)?->load([
                'cartitems' => fn ($query) => $query->orderBy('id')->lockForUpdate(),
            ]);
            if ($cart) {
                // Cart additions lock inventory before taking a variant FK lock.
                $quantities = $cart->cartitems->groupBy('product_variant_id')->map(fn ($items) => $items->sum('quantity'));
                $stock = inventory::whereIn('product_variant_id', $quantities->keys())->orderBy('product_variant_id')
                    ->lockForUpdate()->get()->keyBy('product_variant_id');
                CheckoutCartReview::loadCatalog($cart, lock: true);
            }
            $this->validateCart($cart);
            $shipping = ShippingMethods::sharedLock()->findOrFail(
                $request->validated('shipping_method_id')
            );
            $address = Address::where('user_id', $user->id)->lockForUpdate()->find($request->validated('address_id'));
            if (! $address) {
                throw ValidationException::withMessages([
                    'address_id' => 'Address does not belong to user',
                ]);
            }

            $expectedAddress = $request->validated('expected_address_token');
            if ($expectedAddress !== null && ! hash_equals(OrderAddressSnapshot::reviewToken($address), $expectedAddress)) {
                throw ValidationException::withMessages(['expected_address_token' => __('cart.checkout_address_changed')]);
            }

            $currency = $converter->current();
            $amounts = $totals->calculate($cart, $shipping, $currency);
            $expectedCart = $request->validated('expected_cart_token');
            if ($expectedCart !== null && ! hash_equals(CheckoutCartReview::token($cart, $currency), $expectedCart)) {
                throw ValidationException::withMessages(['expected_cart_token' => __('cart.checkout_cart_changed')]);
            }

            foreach ($quantities as $variantId => $quantity) {
                if (! isset($stock[$variantId])) {
                    throw ValidationException::withMessages([
                        'items' => 'Inventory record not found for a product in your cart',
                    ]);
                }

                if ($stock[$variantId]->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Insufficient stock for a product in your cart',
                    ]);
                }
            }

            $currencyCode = $amounts['currency_code'];
            $paymentMethod = $this->resolvePaymentMethod($request, $paymentCode);
            $isShamCash = $paymentMethod->code === PaymentMethod::SHAM_CASH;

            if ($isShamCash) {
                $requestedCurrency = strtoupper($request->header('X-Currency') ?? $request->query('currency') ?? $currencyCode);
                ShamCashCurrency::validate($requestedCurrency);
                if ($requestedCurrency !== $currencyCode) {
                    throw ValidationException::withMessages(['currency_code' => 'The selected currency is unavailable. Select an active USD or SYP currency for Sham Cash.']);
                }
            }

            $expectedTotal = $request->validated('expected_total');
            if ($expectedTotal !== null && (
                $request->validated('expected_currency') !== $currencyCode
                || ! BigDecimal::of($expectedTotal)->isEqualTo($amounts['total'])
            )) {
                throw ValidationException::withMessages(['expected_total' => __('cart.checkout_total_changed')]);
            }

            $totalLocal = $amounts['total'];
            $totalUsdSnapshot = $amounts['total_usd'];

            $saleorder = SaleOrders::create([
                'user_id' => $user->id,
                'shipping_method_id' => $shipping->id,
                'address_id' => $address->id,
                'address_snapshot' => OrderAddressSnapshot::capture($address),
                'status' => 'pending',
                'shipping_cost' => $shipping->cost,
                'total' => $totalLocal,
                'currency_code' => $currencyCode,
                'exchange_rate' => $amounts['exchange_rate'],
                'total_usd' => $totalUsdSnapshot,
                'total_local' => $totalLocal,
                'shipping_cost_local' => $amounts['shipping'],
            ]);
            $payment = Payment::create([
                'sale_order_id' => $saleorder->id,
                'payment_method_id' => $paymentMethod->id,
                'payment_method_name' => $paymentMethod->name,
                'payment_method_code' => $paymentMethod->code,
                'amount' => $totalLocal,
                'status' => 'pending',
                'paid_at' => null,
                'currency_code' => $currencyCode,
                'exchange_rate' => $amounts['exchange_rate'],
                'amount_usd' => $totalUsdSnapshot,
                'sham_cash_qr_path' => $paymentMethod->qr_path,
                'merchant_reference' => $isShamCash ? (string) Str::uuid() : null,
            ]);

            foreach ($cart->cartitems as $item) {
                SaleOrderItem::create(
                    [
                        'sale_order_id' => $saleorder->id,
                        'product_variant_id' => $item->product_variant_id,
                        'product_name' => $item->productVariants->product->name,
                        'sku' => $item->productVariants->sku,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->productVariants->price,
                        'currency_code' => $currency->code,
                        'exchange_rate' => $currency->rate,
                        'unit_price_local' => (string) $converter->convertDecimal(BigDecimal::of((string) $item->productVariants->price), $currency),
                    ]
                );
            }
            foreach ($stock as $variantId => $inventoryRecord) {
                $inventoryRecord->decrement('quantity', $quantities[$variantId]);
            }

            $cart->cartitems()->delete();

            $this->notifications->customer($saleorder, 'order_placed');
            $this->notifications->staff($saleorder, 'new_order', collectable: $payment->isCash() ? $payment : null);

            return [$saleorder, $payment];
        }, 3);

        $response = [
            'message' => 'Order created successfully',
            'order' => $order,
        ];

        if ($payment->merchant_reference !== null) {
            $response['order'] = [
                'id' => $order->id,
                'branch_id' => $order->branch_id,
                'status' => 'awaiting_payment',
                'total' => $order->payableAmount(),
                'currency_code' => $order->currency_code,
            ];
            $response['sham_cash'] = $payment->setRelation('saleOrder', $order)->shamCashDetails();
        }

        return response()->json($response);
    }

    private function validateCart(?Cart $cart): void
    {
        if (! $cart || $cart->cartitems->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Cart is empty']);
        }

        foreach ($cart->cartitems as $item) {
            if ($item->quantity < 1) {
                throw ValidationException::withMessages(['cart' => 'Cart item quantities must be positive']);
            }
            if (! $item->productVariants?->product?->is_active) {
                throw ValidationException::withMessages(['cart' => 'A product in your cart is no longer available']);
            }
        }
    }

    private function resolvePaymentMethod(StoreSaleOrder $request, ?string $paymentCode): PaymentMethod
    {
        $methods = PaymentMethod::availableAtCheckout();
        if ($paymentCode !== null) {
            $methods->where('code', $paymentCode);
        }

        $id = $request->validated('payment_method_id')
            ?? ($paymentCode === null ? config('payments.default_method_id') : null);

        $method = $id ? $methods->find($id) : $methods->orderBy('id')->first();

        return $method ?? throw ValidationException::withMessages([
            'payment_method_id' => 'No active payment method is available',
        ]);
    }
}
