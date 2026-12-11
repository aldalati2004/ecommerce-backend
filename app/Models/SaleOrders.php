<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'address_id', 'address_snapshot', 'shipping_method_id', 'status', 'shipping_cost', 'total', 'currency_code', 'exchange_rate', 'total_usd', 'total_local', 'shipping_cost_local'])]
#[Hidden(['address_snapshot'])]

class SaleOrders extends Model
{
    use BelongsToBranch;
    use BelongsToStore;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['address_snapshot' => 'array'];
    }

    public function withHistoricalAddress(): static
    {
        $address = $this->address_snapshot['address'] ?? null;

        return $this->setRelation('address', $address === null ? null : collect($address));
    }

    public function shippingMethod()
    {
        return $this->belongsTo(ShippingMethods::class, 'shipping_method_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function address()
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function sale_order_items()
    {
        return $this->hasMany(SaleOrderItem::class, 'sale_order_id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'sale_order_id');
    }

    public function shipment()
    {
        return $this->hasOne(OrderShipment::class, 'sale_order_id');
    }

    public function returns()
    {
        return $this->hasMany(OrderReturn::class, 'sale_order_id');
    }

    public function shipmentStatus(): string
    {
        return $this->shipment?->status
            ?? match ($this->status) {
                'shipped', 'delivered', 'cancelled' => $this->status,
                default => 'unstarted',
            };
    }

    public function canCancel(): bool
    {
        return $this->status === 'pending'
            && $this->payment?->status !== 'paid'
            && ! filled($this->payment?->transfer_reference)
            && in_array($this->shipmentStatus(), ['unstarted', 'ready'], true);
    }

    public function canShip(): bool
    {
        return $this->status !== 'cancelled'
            && ($this->payment?->status === 'paid' || ($this->status === 'pending' && $this->payment?->isCash()
                && in_array($this->payment->status, ['pending', 'failed'], true)));
    }

    public function canRequestReturn(): bool
    {
        return $this->status !== 'cancelled' && $this->shipmentStatus() === 'delivered' && $this->payment?->status === 'paid';
    }

    public function shamCashPayment(bool $lock = false): Payment
    {
        $payment = $this->payment()->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        abort_unless($payment->isShamCash(), 404);

        return $payment->setRelation('saleOrder', $this);
    }

    public function payableAmount(): string
    {
        return (string) ($this->total_local ?? $this->total);
    }

    public function invoice()
    {
        return $this->hasOne(Invoices::class, 'sale_order_id');
    }

    public function issueInvoice(): Invoices
    {
        return $this->invoice()->firstOrCreate([], [
            'store_id' => $this->store_id,
            'branch_id' => $this->branch_id,
            'invoice_number' => 'INV-'.str_pad($this->id, 11, '0', STR_PAD_LEFT),
            'issued_at' => now(),
        ]);
    }
}
