<?php

namespace App\Observers;

use App\Domain\Currency\CurrencyRepository;
use App\Models\Currency;
use App\Models\ExchangeRateHistory;
use Illuminate\Support\Facades\Auth;

class CurrencyObserver
{
    public function __construct(
        private readonly CurrencyRepository $currencies,
    ) {}

    public function saved(Currency $currency): void
    {
        $this->currencies->flush($currency->store_id);
    }

    public function updated(Currency $currency): void
    {
        if (! $currency->wasChanged('rate')) {
            return;
        }

        $history = new ExchangeRateHistory([
            'currency_id' => $currency->id,
            'old_rate' => $currency->getOriginal('rate'),
            'new_rate' => $currency->rate,
            'changed_by' => Auth::id(),
        ]);
        $history->store_id = $currency->store_id;
        $history->save();
    }

    public function deleted(Currency $currency): void
    {
        $this->currencies->flush($currency->store_id);
    }
}
