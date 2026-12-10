<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'symbol' => $this->symbol,
            'decimal_places' => $this->decimal_places,
            'rate' => $this->rate,
            'is_base' => $this->is_base,
            'is_active' => $this->is_active,
        ];
    }
}
