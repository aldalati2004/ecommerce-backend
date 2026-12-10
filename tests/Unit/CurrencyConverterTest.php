<?php

namespace Tests\Unit;

use App\Domain\Currency\Currency;
use App\Domain\Currency\CurrencyConverter;
use App\Domain\Currency\CurrencyRepository;
use Tests\TestCase;

class CurrencyConverterTest extends TestCase
{
    private function converter(): CurrencyConverter
    {
        return new CurrencyConverter(new CurrencyRepository);
    }

    private function currency(string $code, string $rate, int $decimals = 2): Currency
    {
        return new Currency($code, $code, null, '$', $decimals, $rate, $code === 'USD', true);
    }

    public function test_base_currency_returns_same_amount(): void
    {
        $usd = $this->currency('USD', '1');

        $this->assertSame(12.35, $this->converter()->convert(12.35, $usd));
    }

    public function test_converts_using_rate(): void
    {
        $eur = $this->currency('EUR', '0.92');

        $this->assertSame(92.0, $this->converter()->convert(100.0, $eur));
    }

    public function test_rounds_to_currency_decimals(): void
    {
        $syp = $this->currency('SYP', '13000', 0);

        $this->assertSame(1300000.0, $this->converter()->convert(100.0, $syp));

        $jpy = $this->currency('JPY', '150.456', 0);
        $this->assertSame(15046.0, $this->converter()->convert(100.0, $jpy));
    }
}
