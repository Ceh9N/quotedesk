<?php

namespace App\Money;

use InvalidArgumentException;

/**
 * Decimal numbers held as integers: 12.50 with scale 2 is 1250.
 * Nothing here goes through a float, so nothing can drift by a cent.
 */
final class FixedPoint
{
    /** Longest whole part accepted, far below what a 64-bit integer can hold. */
    private const MAX_WHOLE_DIGITS = 9;

    /**
     * Reads "12.5" as 1250 for scale 2. Returns null for anything else,
     * including signs, exponents, thousands separators and extra decimals.
     */
    public static function parse(string $value, int $scale): ?int
    {
        $pattern = '/^(\d{1,'.self::MAX_WHOLE_DIGITS.'})(?:\.(\d{1,'.$scale.'}))?$/D';

        if (preg_match($pattern, $value, $parts) !== 1) {
            return null;
        }

        return (int) ($parts[1].str_pad($parts[2] ?? '', $scale, '0'));
    }

    /** Writes 1250 as "12.50". Pass a separator to group thousands. */
    public static function format(int $value, int $scale, string $separator = ''): string
    {
        self::requireNotNegative($value);

        $unit = 10 ** $scale;
        $whole = strrev(implode(strrev($separator), str_split(strrev((string) intdiv($value, $unit)), 3)));

        return $whole.'.'.str_pad((string) ($value % $unit), $scale, '0', STR_PAD_LEFT);
    }

    /** Same as format(), without zeros that carry no information: 1.500 is "1.5". */
    public static function formatShort(int $value, int $scale, string $separator = ''): string
    {
        return rtrim(rtrim(self::format($value, $scale, $separator), '0'), '.');
    }

    /**
     * $value * $factor / $divisor, with half a unit rounded up.
     *
     * The whole part is divided first, so the product stays small enough
     * for an integer. PHP would otherwise switch to a float without a warning.
     */
    public static function multiplyDivide(int $value, int $factor, int $divisor): int
    {
        self::requireNotNegative($value);
        self::requireNotNegative($factor);

        $remainder = ($value % $divisor) * $factor;

        return intdiv($value, $divisor) * $factor
            + intdiv($remainder, $divisor)
            + (($remainder % $divisor) * 2 >= $divisor ? 1 : 0);
    }

    private static function requireNotNegative(int $value): void
    {
        if ($value < 0) {
            throw new InvalidArgumentException("Negative amounts are not supported: {$value}");
        }
    }
}
