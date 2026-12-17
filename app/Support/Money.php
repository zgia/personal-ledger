<?php

namespace App\Support;

class Money
{
    public static function parseToCents(string|int|float|null $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);
        $normalized = str_replace(['€', ' ', "\u{00A0}"], '', $normalized);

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

    public static function format(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);
        $whole    = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        return ($negative ? '-' : '').'€'.number_format($whole, 0, '.', ',').'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    public static function toDecimalString(int $cents): string
    {
        $absolute = abs($cents);
        $sign     = $cents < 0 ? '-' : '';

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
