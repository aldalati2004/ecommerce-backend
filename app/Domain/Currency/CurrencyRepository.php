<?php

namespace App\Domain\Currency;

use App\Models\Currency as CurrencyModel;
use App\Support\StoreContext;
use Illuminate\Support\Facades\Cache;

class CurrencyRepository
{
    private const CACHE_KEY = 'currencies:store:';

    private const CACHE_TTL = 3600;

    public function all(): array
    {
        $storeId = StoreContext::id();
        $rows = Cache::remember(self::CACHE_KEY.$storeId, self::CACHE_TTL, function () use ($storeId) {
            return CurrencyModel::query()
                ->where('store_id', $storeId)
                ->orderByDesc('is_base')
                ->orderBy('code')
                ->get()
                ->map(fn (CurrencyModel $model) => Currency::fromModel($model)->toArray())
                ->all();
        });

        return array_map(
            fn (array $row) => Currency::fromArray($row),
            $rows
        );
    }

    public function allActive(): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (Currency $currency) => $currency->isActive
        ));
    }

    public function findByCode(string $code): ?Currency
    {
        $code = strtoupper($code);

        foreach ($this->all() as $currency) {
            if ($currency->code === $code) {
                return $currency;
            }
        }

        return null;
    }

    public function base(): Currency
    {
        foreach ($this->all() as $currency) {
            if ($currency->isBase) {
                return $currency;
            }
        }

        return new Currency('USD', 'US Dollar', 'دولار أمريكي', '$', 2, '1', true, true);
    }

    public function resolve(?string $code): Currency
    {
        if ($code === null) {
            return $this->base();
        }

        $currency = $this->findByCode($code);

        return ($currency !== null && $currency->isActive) ? $currency : $this->base();
    }

    public function flush(?int $storeId = null): void
    {
        Cache::forget(self::CACHE_KEY.($storeId ?? StoreContext::id()));
    }
}
