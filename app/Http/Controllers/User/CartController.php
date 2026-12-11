<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\StoreCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Http\Resources\User\CartResource;
use App\Models\Cart;
use App\Models\inventory;
use App\Models\productVariant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class CartController extends Controller
{
    #[OA\Get(
        path: '/api/Cartuser',
        description: 'Get the authenticated user cart. Prices are converted to the currency sent in X-Currency header.',
        summary: 'Get cart',
        security: [['Bearer' => []]],
        tags: ['User - Cart'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/X-Currency')]
    #[OA\Response(
        response: 200,
        description: 'Cart with items, per-line money objects, summary and warnings',
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(ref: '#/components/schemas/ReviewedUserCartIndex'),
            example: [
                'data' => [
                    'id' => 1,
                    'currency' => 'SYP',
                    'item_count' => 1,
                    'total_quantity' => 2,
                    'items' => [[
                        'id' => 1,
                        'quantity' => 2,
                        'max_quantity' => 10,
                        'unit_price' => [
                            'amount' => '1199',
                            'currency' => 'SYP',
                            'formatted' => '15,587,000 SYP',
                            'base' => ['amount' => '1199.00', 'currency' => 'USD', 'formatted' => '$1,199.00'],
                        ],
                        'compare_at_price' => null,
                        'line_total' => [
                            'amount' => '31174000',
                            'currency' => 'SYP',
                            'formatted' => '31,174,000 SYP',
                            'base' => ['amount' => '2398.00', 'currency' => 'USD', 'formatted' => '$2,398.00'],
                        ],
                        'product' => ['id' => 1, 'name' => 'iPhone 16 Pro', 'slug' => null, 'image_url' => null],
                        'variant' => [
                            'id' => 1,
                            'sku' => 'IPHONE16PRO-256',
                            'options' => [['name' => 'Storage', 'value' => '256GB']],
                            'image_url' => null,
                            'stock' => ['in_stock' => true, 'low_stock' => false],
                        ],
                        'issues' => [],
                    ]],
                    'summary' => [
                        'subtotal' => ['amount' => '31174000', 'currency' => 'SYP', 'formatted' => '31,174,000 SYP', 'base' => ['amount' => '2398.00', 'currency' => 'USD', 'formatted' => '$2,398.00']],
                        'discount' => null,
                        'shipping' => null,
                        'tax' => null,
                        'total' => ['amount' => '31174000', 'currency' => 'SYP', 'formatted' => '31,174,000 SYP', 'base' => ['amount' => '2398.00', 'currency' => 'USD', 'formatted' => '$2,398.00']],
                    ],
                    'warnings' => [],
                ],
            ]
        )
    )]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    public function index()
    {
        $cart = Cart::with([
            'cartitems.productVariants.product.productImages',
            'cartitems.productVariants.inventory',
            'cartitems.productVariants.VariantSpecifications.specification',
        ])
            ->where('user_id', Auth::id())
            ->first();

        if (! $cart) {
            return response()->json(['data' => CartResource::emptyData()], 200);
        }

        return new CartResource($cart);
    }

    #[OA\Post(
        path: '/api/Cartuser',
        description: 'Add a product variant to the cart.',
        summary: 'Add item to cart',
        security: [['Bearer' => []]],
        tags: ['User - Cart'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['product_variant_id', 'quantity'],
                properties: [
                    new OA\Property(property: 'product_variant_id', type: 'integer', example: 1),
                    new OA\Property(property: 'quantity', type: 'integer', example: 2),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Cart item created', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserCartStore201'))]
    #[OA\Response(response: 200, description: 'Existing item quantity increased', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserCartStore200'))]
    #[OA\Response(response: 422, description: 'Validation or stock error')]
    public function store(StoreCartRequest $request)
    {
        $user = Auth::user();
        $validated = $request->validated();
        $variant = productVariant::whereKey(
            $validated['product_variant_id']
        )
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->first();

        if (! $variant) {
            return response()->json([
                'message' => 'This product variant is unavailable or its product is inactive.',
            ], 422);
        }

        /** @var User $user */
        return DB::transaction(function () use ($user, $validated) {
            $cart = Cart::lockForUser($user, create: true);
            $inventoryRecord = inventory::where(
                'product_variant_id',
                $validated['product_variant_id']
            )->lockForUpdate()->first();

            if (! $inventoryRecord) {
                return response()->json([
                    'message' => 'No inventory record found for this product variant',
                ], 422);
            }

            $stock = (int) $inventoryRecord->quantity;
            $cartItem = $cart->cartitems()
                ->where('product_variant_id', $validated['product_variant_id'])
                ->first();

            $currentQuantity = $cartItem ? (int) $cartItem->quantity : 0;
            $newQuantity = $currentQuantity + (int) $validated['quantity'];

            if ($newQuantity > $stock) {
                return response()->json([
                    'message' => 'Insufficient stock',
                    'available_stock' => $stock,
                    'quantity_in_cart' => $currentQuantity,
                    'requested_quantity' => (int) $validated['quantity'],
                ], 422);
            }
            if ($cartItem) {
                $cartItem->increment('quantity', $validated['quantity']);
                $cartItem->refresh();

                return response()->json([
                    'message' => 'Cart item quantity increased successfully',
                    'item' => $cartItem,
                ], 200);
            }

            $cartItem = $cart->cartitems()->create([
                'product_variant_id' => $validated['product_variant_id'],
                'quantity' => $validated['quantity'],
            ]);

            return response()->json([
                'message' => 'Cart item created successfully',
                'cart_id' => $cart->id,
                'item' => $cartItem,
                'items_count' => $cart->cartitems()->count(),
            ], 201);
        }, 3);
    }

    #[OA\Put(
        path: '/api/Cartuser/{cartItemid}',
        description: 'Update cart item quantity',
        summary: 'Update cart item quantity',
        security: [['Bearer' => []]],
        tags: ['User - Cart'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'cartItemid', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['quantity'],
                properties: [
                    new OA\Property(property: 'quantity', type: 'integer', example: 3),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserCartUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateCartRequest $request, int $id)
    {
        $user = Auth::user();
        $validated = $request->validated();

        $quantity = (int) $validated['quantity'];

        return DB::transaction(function () use ($user, $id, $quantity) {
            $cart = Cart::lockForUser($user);
            if (! $cart) {
                return response()->json(['message' => 'Cart not found'], 400);
            }

            $cartItem = $cart->cartitems()->findOrFail($id);
            if ($quantity === 0) {
                $cartItem->delete();

                return response()->json(['message' => 'Product removed from cart'], 200);
            }

            $variant = productVariant::whereKey($cartItem->product_variant_id)
                ->whereHas('product', fn ($query) => $query->where('is_active', true))
                ->exists();
            if (! $variant) {
                return response()->json([
                    'message' => 'This product variant is unavailable or its product is inactive.',
                ], 422);
            }

            $inventoryRecord = inventory::where(
                'product_variant_id',
                $cartItem->product_variant_id
            )->lockForUpdate()->first();

            if (! $inventoryRecord) {
                return response()->json([
                    'message' => 'No inventory record found',
                    'available quantity ' => 0,
                ], 422);
            }

            $stock = (int) $inventoryRecord->quantity;

            if ($quantity > $stock) {
                return response()->json([
                    'message' => 'Insufficient  stoke',
                    'available_quantity' => $stock,
                    'requested_quantity' => (int) $quantity,
                ], 422);
            }

            $cartItem->update([
                'quantity' => $quantity,
            ]);

            return response()->json([
                'message' => 'Cart item updated successfully',
                'item' => $cartItem,
            ], 200);
        }, 3);
    }

    #[OA\Delete(
        path: '/api/Cartuser/{variant_id}',
        description: 'Remove item from cart',
        summary: 'Remove item from cart',
        security: [['Bearer' => []]],
        tags: ['User - Cart'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'variant_id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $variant_id)
    {
        $user = Auth::user();
        return DB::transaction(function () use ($user, $variant_id) {
            $cart = Cart::lockForUser($user);

            if (! $cart) {
                return response()->json(['message' => 'Cart not found'], 400);
            }

            $cartItem = $cart->cartitems()->where('product_variant_id', $variant_id)->firstOrFail();
            $cartItem->delete();

            return response()->json(['message' => 'Product removed from cart successfully'], 200);
        }, 3);
    }

    #[OA\Delete(
        path: '/api/Cartuser',
        description: 'Clear cart',
        summary: 'Clear cart',
        security: [['Bearer' => []]],
        tags: ['User - Cart'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function clear()
    {

        $user = Auth::user();
        return DB::transaction(function () use ($user) {
            $cart = Cart::lockForUser($user);

            if (! $cart) {
                return response()->json(['message' => 'Cart not found'], 400);
            }
            $cart->cartitems()->delete();

            return response()->json(['message' => 'cart is empty'], 200);
        }, 3);
    }
}
