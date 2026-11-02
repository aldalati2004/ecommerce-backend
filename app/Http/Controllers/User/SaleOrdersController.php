<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaleOrder\StoreSaleOrder;
use App\Models\Address;
use App\Models\inventory;
use App\Models\Payment;
use App\Models\SaleOrderItem;
use App\Models\SaleOrders;
use App\Models\ShippingMethods;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaleOrdersController extends Controller
{
    public function index()
    {
        $saleOrders = SaleOrders::where('user_id', Auth::id())->get();
        return response()->json($saleOrders, 200);
    }

    public function checkout(StoreSaleOrder $request)
    {

        $order =  DB::transaction(function () use ($request) {
            $user = Auth::user();
            /** @var \App\Models\Cart*/
            $cart = $user->cart;
            

            if (!$cart || !$cart->cartitems()->exists()) {

                throw new RuntimeException('Cart is empty');
            }
            $shipping = ShippingMethods::findOrFail(
                $request->validated('shipping_method_id')
            );
            $address = Address::findOrFail(
                $request->validated('address_id')
            );

            if ((int) $address->user_id !== (int)$user->id) {
                throw new RuntimeException('address does not belong to user');
            }


            foreach ($cart->cartitems  as $item) {
                $inventoryRecord  = inventory::where(
                    'product_variant_id',
                    $item->product_variant_id
                )->lockForUpdate()->first();

                if (!$inventoryRecord) {
                    throw new RuntimeException('Inventory record not found');
                }

                if ($inventoryRecord->quantity < (int)$item->quantity) {
                    throw new RuntimeException('Insufficient stock');
                }
            }

            $total = 0;
            foreach ($cart->cartitems as $item) {
                $unit_price = $item->productVariants->price;
                $total += $item->quantity * $unit_price;
            }
            $total += $shipping->cost;

            $saleorder = SaleOrders::create([
                'user_id' => $user->id,
                'shipping_method_id' => $shipping->id,
                'address_id' => $address->id,
                'status' => 'pending',
                'shipping_cost' => $shipping->cost,
                'total' => $total,
            ]);
            $invoice = $saleorder->invoice()->create([
                'invoice_number' => 'INV-' . str_pad($saleorder->id, 11, '0', STR_PAD_LEFT),
                'issued_at' => now(),
            ]);

            $payment = Payment::create([
                'sale_order_id' => $saleorder->id,
                'payment_method_id' => 1,
                'amount' => $total,
                'status' => 'pending',
                'paid_at' => null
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
                    ]
                );
            }
            foreach ($cart->cartitems as $item) {
                $inventoryRecord = inventory::where(
                    'product_variant_id',
                    $item->product_variant_id
                )->lockForUpdate()->first();

                $inventoryRecord->decrement('quantity', $item->quantity);
            }

            
            $cart->cartitems()->delete();
            return $saleorder;
        });


        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order
        ], 200);
    }
}
