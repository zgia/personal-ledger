<?php

namespace App\Support;

class Money
{
    public const SYMBOLS = [
        'EUR' => '€', 'CNY' => '¥', 'USD' => '$', 'HKD' => 'HK$', 'GBP' => '£',
        'JPY' => 'JP¥', 'TWD' => 'NT$', 'SGD' => 'S$', 'AUD' => 'A$', 'CAD' => 'CA$',
        'NZD' => 'NZ$', 'CHF' => 'CHF', 'MOP' => 'MOP$', 'KRW' => '₩', 'THB' => '฿',
    ];

    public static function parseToCents(string|int|float|null $value, string $currency = 'EUR'): ?int
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);
        $normalized = str_replace([' ', "\u{00A0}"], '', $normalized);

        $symbol = self::SYMBOLS[$currency];
        if (str_starts_with($normalized, $symbol)) {
            $normalized = substr($normalized, strlen($symbol));
        }

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            if (! preg_match('/^\d{1,8}(?:,\d{3})+(?:\.\d{1,2})?$/', $normalized)) {
                return null;
            }
            $normalized = str_replace(',', '', $normalized);
        } elseif (preg_match('/^\d{1,8},\d{1,2}$/', $normalized)) {
            $normalized = str_replace(',', '.', $normalized);
        }

        if (! preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $normalized)) {
            return null;
        }

        $parts    = explode('.', $normalized, 2);
        $whole    = (int) $parts[0];
        $fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';

        return ($whole * 100) + (int) $fraction;
    }

    public static function format(int $cents, string $currency = 'EUR'): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);
        $whole    = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        return ($negative ? '-' : '').self::SYMBOLS[$currency].number_format($whole, 0, '.', ',').'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    public static function toDecimalString(int $cents): string
    {
        $absolute = abs($cents);
        $sign     = $cents < 0 ? '-' : '';

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
