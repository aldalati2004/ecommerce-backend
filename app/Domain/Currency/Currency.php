<?php

namespace App\Domain\Currency;

use App\Models\Currency as CurrencyModel;

final class Currency
{
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly ?string $nameAr,
        public readonly string $symbol,
        public readonly int $decimalPlaces,
        public readonly string $rate,
        public readonly bool $isBase,
        public readonly bool $isActive,
    ) {}

    public static function fromModel(CurrencyModel $model): self
    {
        return new self(
            code: strtoupper($model->code),
            name: $model->name,
            nameAr: $model->name_ar,
            symbol: $model->symbol,
            decimalPlaces: (int) $model->decimal_places,
            rate: (string) $model->rate,
            isBase: (bool) $model->is_base,
            isActive: (bool) $model->is_active,
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            code: strtoupper($data['code']),
            name: $data['name'],
            nameAr: $data['name_ar'] ?? null,
            symbol: $data['symbol'],
            decimalPlaces: (int) $data['decimal_places'],
            rate: (string) $data['rate'],
            isBase: (bool) $data['is_base'],
            isActive: (bool) $data['is_active'],
        );
    }

    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'name_ar' => $this->nameAr,
            'symbol' => $this->symbol,
            'decimal_places' => $this->decimalPlaces,
            'rate' => $this->rate,
            'is_base' => $this->isBase,
            'is_active' => $this->isActive,
        ];
    }

    public function rate(): float
    {
        return (float) $this->rate;
    }
}
