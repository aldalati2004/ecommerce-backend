<?php

namespace App\Http\Resources\Public;

use App\Enum\CurrencyCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $enum = CurrencyCode::tryFrom($this->code);

        return [
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->nameAr,
            'label' => $enum?->trans(app()->getLocale()) ?? $this->name,
            'symbol' => $this->symbol,
            'decimal_places' => $this->decimalPlaces,
            'rate' => $this->rate,
            'is_base' => $this->isBase,
        ];
    }
}
