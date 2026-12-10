<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['updated_by'])]
class OrderShipment extends Model
{
    public const NEXT = [
        'unstarted' => ['ready'],
        'ready' => ['shipped'],
        'shipped' => ['out_for_delivery', 'delivered'],
        'out_for_delivery' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    protected function casts(): array
    {
        return ['estimated_delivery_date' => 'date:Y-m-d'];
    }
}
