<?php

namespace App\Support;

/** Formats an amount with its currency, e.g. "Rp 1.250.000" (Indonesian) or "$12,500.00" (English). */
class Money
{
    private const SYMBOLS = ['IDR' => 'Rp', 'USD' => '$', 'EUR' => '€', 'SGD' => 'S$', 'MYR' => 'RM', 'JPY' => '¥', 'CNY' => 'CN¥', 'AUD' => 'A$', 'GBP' => '£'];

    private const NO_DECIMALS = ['IDR', 'JPY'];

    public static function format(null|int|float|string $amount, ?string $currency = null, ?string $locale = null): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $currency = strtoupper($currency ?: config('cargotrace.default_currency', 'IDR'));
        $decimals = in_array($currency, self::NO_DECIMALS, true) ? 0 : 2;
        $indonesian = ($locale ?? app()->getLocale()) === 'id';

        $number = number_format((float) $amount, $decimals, $indonesian ? ',' : '.', $indonesian ? '.' : ',');
        $symbol = self::SYMBOLS[$currency] ?? $currency;

        // "Rp 1.000" and "RM 10.00" take a space after a letter symbol; "$10.00", "S$10.00" and "€10,00" do not.
        return $symbol . (preg_match('/\p{L}$/u', $symbol) ? ' ' : '') . $number;
    }
}
