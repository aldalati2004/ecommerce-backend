<?php

namespace App\Enum;

use App\Http\Traits\EnumTrait;

enum CurrencyCode: string
{
    use EnumTrait;

    case USD = 'USD';
    case EUR = 'EUR';
    case SYP = 'SYP';
}
