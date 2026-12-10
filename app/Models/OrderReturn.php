<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_order_item_id', 'quantity', 'reason', 'status', 'currency_code'])]
#[Hidden(['updated_by'])]
class OrderReturn extends Model
{
    use BelongsToStore;

    public const NEXT = [
        'requested' => ['approved', 'rejected'],
        'approved' => ['received', 'rejected'],
        'received' => ['refunded'],
        'rejected' => [],
        'refunded' => [],
    ];

    protected function casts(): array
    {
        return ['restocked' => 'boolean', 'refund_amount' => 'decimal:4'];
    }
}
