<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\StoreCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Http\Resources\User\CartResource;
use App\Models\Cart;
use App\Models\inventory;
use App\Models\productVariant;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cart = Cart::with([
            'cartitems.productVariants.product',
            'cartitems.productVariants.inventory',
            'cartitems.productVariants.VariantSpecifications'
        ])
            ->where('user_id', Auth::id())
            ->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Your cart is empty',
                'items' => [],
            ], 200);
        }

        return new CartResource($cart);
    }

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

        if (!$variant) {
            return response()->json([
                'message' => 'This product variant is unavailable or its product is inactive.',
            ], 422);
        }

        /** @var \App\Models\User $user */
        $cart = $user->cart()->firstOrCreate([]);

        $stock = inventory::where(
            'product_variant_id',
            $validated['product_variant_id']
        )->value('quantity');

        if ($stock === null) {
            return response()->json([
                'message' => 'No inventory record found for this product variant',
            ], 422);
        }
        $cartItem = $cart->cartitems()->where('product_variant_id', $validated['product_variant_id'])->first();

        $currentQuantity = $cartItem ? (int) $cartItem->quantity : 0;
        $newQuantity = $currentQuantity + (int) $validated['quantity'];

        if ($newQuantity > (int) $stock) {
            return response()->json([
                'message' => 'Insufficient stock',
                'available_stock' => (int) $stock,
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
    }

    public function update(UpdateCartRequest $request, int $id)
    {
        $user = Auth::user();
        $validated = $request->validated();

        $cart = $user->cart;
        if (!$cart) {
            return response()->json(['message' => 'Cart not found'], 400);
        }

        $cartItem = $cart->cartitems()->findOrFail($id);
        $quantity = $validated['quantity'];

        if ($quantity === 0) {
            $cartItem->delete();
            return response()->json(['message' => 'Product removed from cart'], 200);
        }

        $variant = productVariant::whereKey(
            $cartItem->product_variant_id
        )
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->first();

        if (!$variant) {
            return response()->json([
                'message' => 'This product variant is unavailable or its product is inactive.',
            ], 422);
        }

        $stoke = inventory::where(
            'product_variant_id',
            $cartItem->product_variant_id
        )->value('quantity');

        if ($stoke === null) {
            return response()->json([
                'message' => 'No inventory record found',
                'available quantity ' => 0
            ], 422);
        }

        if ($quantity > (int)$stoke) {
            return response()->json([
                'message' => 'Insufficient  stoke',
                'available_quantity' => (int)$stoke,
                'requested_quantity' => (int)$quantity
            ], 422);
        }

        $cartItem->update([
            'quantity' => $quantity,
        ]);
        return response()->json([
            'message' => 'Cart item updated successfully',
            'item' => $cartItem,
        ], 200);
    }

    public function destroy(int $variant_id)
    {
        $user = Auth::user();
        $cart = $user->cart;


        if (!$cart) {
            return response()->json(['message' => 'Cart not found'], 400);
        }

        $cartItem = $cart->cartitems()->where('product_variant_id', $variant_id)->firstOrFail();
        $cartItem->delete();

        return response()->json(['message' => 'Product removed from cart successfully'], 200);
    }

    public function clear()
    {

        $user = Auth::user();
        $cart = $user->cart;

        if (!$cart) {
            return response()->json(['message' => 'Cart not found'], 400);
        }
        $cart->cartitems()->delete();
        return response()->json(['message' => 'cart is empty'], 200);
    }
}
