<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'payment id' => $this->id,

            'sale_order' => $this->whenLoaded('saleOrder', function ($saleOrder) {
                return [
                    'sale_order id' => $saleOrder->id,
                    'user_id' => $saleOrder->user_id,
                    'name user '=> $saleOrder->user->name,
                    'total_amount' => $saleOrder->total,
                    'status' => $saleOrder->status,
                ];
            }),

           

            'payment_method' => $this->whenLoaded('paymentMethod', function ($paymentMethod) {
                return [
                    'id' => $paymentMethod->id,
                    'name' => $paymentMethod->name,
                ];
            }),

            'total_amount' => $this->amount,
            'Payment_status' => $this->status,
            'created_at' => $this->created_at,
            'paid_at' => $this->paid_at,
        ];
    }
}
