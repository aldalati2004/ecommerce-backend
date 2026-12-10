<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cart Configuration
    |--------------------------------------------------------------------------
    |
    | max_quantity_per_item : ceiling for the "max_quantity" shown per cart
    |                        line (actual stock may lower it further).
    | low_stock_threshold    : stock at or below this is flagged low_stock.
    |
    */

    'max_quantity_per_item' => env('CART_MAX_QUANTITY_PER_ITEM', 10),

    'low_stock_threshold' => env('CART_LOW_STOCK_THRESHOLD', 5),

];
