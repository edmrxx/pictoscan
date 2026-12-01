<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * VAT for VAT-inclusive amounts.
 *
 *   amount_after_discount = gross - discount   (VAT-inclusive)
 *   total_vat             = round(after * rate / (100 + rate), 2)   half up
 *   net_of_vat            = after - total_vat
 *
 * All math uses integer cents. Floats are used only to read the input
 * (round(value * 100)). net_of_vat + total_vat always equals after.
 *
 * The same formula is in resources/js/lib/vat.js (live preview).
 */
final class VatCalculator
{
    /** 999,999,999.99 in cents. */
    public const MAX_CENTS = 99_999_999_999;

    /**
     * @return array{amount_after_discount: string, total_vat: string, net_of_vat: string}
     *
     * @throws InvalidArgumentException
     */
    public function calculate(string|float|int $gross, string|float|int $discount, int $rate): array
    {
        if ($rate < 0 || $rate > 100) {
            throw new InvalidArgumentException('The VAT rate must be from 0 to 100.');
        }

        $grossCents = self::toCents($gross, 'gross amount');
        $discountCents = self::toCents($discount, 'discount');

        if ($discountCents > $grossCents) {
            throw new InvalidArgumentException('The discount cannot be more than the gross amount.');
        }

        $afterCents = $grossCents - $discountCents;
        $vatCents = self::vatCents($afterCents, $rate);
        $netCents = $afterCents - $vatCents;

        return [
            'amount_after_discount' => self::format($afterCents),
            'total_vat' => self::format($vatCents),
            'net_of_vat' => self::format($netCents),
        ];
    }

    /**
     * VAT part of a VAT-inclusive amount, in cents, rounded half up.
     */
    public static function vatCents(int $afterCents, int $rate): int
    {
        return intdiv(2 * $afterCents * $rate + (100 + $rate), 2 * (100 + $rate));
    }

    /**
     * Convert an input value to integer cents (input edge only).
     *
     * @throws InvalidArgumentException
     */
    public static function toCents(string|float|int $value, string $label = 'amount'): int
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', trim($value));

            if ($value === '' || ! is_numeric($value)) {
                throw new InvalidArgumentException("The {$label} must be a number.");
            }
        }

        $cents = (int) round((float) $value * 100);

        if ($cents < 0) {
            throw new InvalidArgumentException("The {$label} cannot be negative.");
        }

        if ($cents > self::MAX_CENTS) {
            throw new InvalidArgumentException("The {$label} cannot be more than 999,999,999.99.");
        }

        return $cents;
    }

    /**
     * Integer cents to a 2-decimal string, for example 178571 -> "1785.71".
     */
    public static function format(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
