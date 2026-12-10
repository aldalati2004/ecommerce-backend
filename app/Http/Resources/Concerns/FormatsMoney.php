<?php

namespace App\Http\Resources\Concerns;

use App\Domain\Currency\CurrencyConverter;

trait FormatsMoney
{
    protected function money(float $usdAmount): array
    {
        return app(CurrencyConverter::class)->convertToArray($usdAmount);
    }
}
