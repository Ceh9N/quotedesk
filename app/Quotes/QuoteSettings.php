<?php

namespace App\Quotes;

use App\Money\FixedPoint;
use InvalidArgumentException;

/** Typed access to config/quotedesk.php that rejects values it cannot use. */
final class QuoteSettings
{
    public static function currency(): string
    {
        $currency = (string) config('quotedesk.currency');

        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw new InvalidArgumentException("QUOTEDESK_CURRENCY must be a three-letter code, got \"{$currency}\"");
        }

        return $currency;
    }

    public static function vatRounding(): VatRounding
    {
        $value = (string) config('quotedesk.vat_rounding');

        return VatRounding::tryFrom($value)
            ?? throw new InvalidArgumentException("QUOTEDESK_VAT_ROUNDING must be per_rate or per_line, got \"{$value}\"");
    }

    /** Printed at the top of the client page and the PDF. */
    public static function companyName(): string
    {
        return (string) config('quotedesk.company_name');
    }

    public static function companyDetails(): string
    {
        return (string) config('quotedesk.company_details');
    }

    /** Dates are stored in UTC and shown in this time zone. */
    public static function timezone(): string
    {
        $timezone = (string) config('quotedesk.timezone');

        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            throw new InvalidArgumentException("QUOTEDESK_TIMEZONE is not a known time zone: \"{$timezone}\"");
        }

        return $timezone;
    }

    public static function linkDays(): int
    {
        $days = filter_var(config('quotedesk.link_days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]);

        return $days !== false
            ? $days
            : throw new InvalidArgumentException('QUOTEDESK_LINK_DAYS must be a whole number from 1 to 365');
    }

    /** @return non-empty-list<int> rates in basis points: 21% is 2100 */
    public static function vatRatesBps(): array
    {
        return array_map(function (string $rate): int {
            $bps = FixedPoint::parse(trim($rate), 2);

            if ($bps === null || $bps > 10_000) {
                throw new InvalidArgumentException("QUOTEDESK_VAT_RATES has an invalid percentage: \"{$rate}\"");
            }

            return $bps;
        }, explode(',', (string) config('quotedesk.vat_rates')));
    }
}
