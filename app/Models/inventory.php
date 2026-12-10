<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_variant_id', 'quantity'])]
class inventory extends Model
{
    use BelongsToStore;
    use BelongsToBranch;
    public function productvariant()
    {
        return $this->belongsTo(productVariant::class, 'product_variant_id');
    }

    public function decreaseStock(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException(
                'Quantity must be greater than zero.'
            );
        }

        if ($this->quantity < $quantity) {
            throw new \DomainException('The requested quantity is greater than the quantity available in stock');
        }

        $this->decrement('quantity', $quantity);
    }

    public function increaseStock(int $quantity): void
    {

        if ($quantity <= 0) {
            throw new \InvalidArgumentException(
                'Quantity must be greater than zero.'
            );
        }

        $this->increment('quantity', $quantity);
    }
}
