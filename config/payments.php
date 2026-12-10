<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Payment Method
    |--------------------------------------------------------------------------
    |
    | Used at checkout when the request does not specify a payment_method_id.
    | When null, the first active payment method is used.
    |
    */

    'default_method_id' => env('PAYMENT_METHOD_ID'),

    'sham_cash_sandbox' => env('APP_ENV') === 'testing' && (bool) env('SHAM_CASH_SANDBOX', false),

];
