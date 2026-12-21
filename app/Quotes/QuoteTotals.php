<?php

namespace App\Quotes;

use App\Money\Allocation;

final readonly class QuoteTotals
{
    /** @param list<VatSummary> $vat highest rate first */
    private function __construct(
        /** Sum of the lines, after line discounts and before the quote discount. */
        public int $linesCents,
        public int $discountCents,
        public int $netCents,
        public array $vat,
        public int $vatCents,
        public int $grossCents,
    ) {}

    /** @param iterable<QuoteLine> $lines */
    public static function of(iterable $lines, VatRounding $rounding, ?Discount $discount = null): self
    {
        $linesByRate = [];
        foreach ($lines as $line) {
            $linesByRate[$line->vatRateBps][] = $line->netCents();
        }
        krsort($linesByRate);

        $sums = array_map(array_sum(...), $linesByRate);
        $linesTotal = array_sum($sums);
        $discountTotal = $discount?->centsOff($linesTotal) ?? 0;

        // Each VAT rate carries its share of the discount. Otherwise VAT would
        // be charged on money the client does not pay.
        $shares = Allocation::split($discountTotal, $sums);

        $vat = [];
        foreach ($linesByRate as $rate => $lineAmounts) {
            $net = $sums[$rate] - $shares[$rate];
            $vat[] = new VatSummary($rate, $net, match ($rounding) {
                VatRounding::PerRate => QuoteLine::vatCents($net, $rate),
                VatRounding::PerLine => self::vatPerLine($lineAmounts, $shares[$rate], $rate),
            });
        }

        $netTotal = $linesTotal - $discountTotal;
        $vatTotal = array_sum(array_column($vat, 'vatCents'));

        return new self($linesTotal, $discountTotal, $netTotal, $vat, $vatTotal, $netTotal + $vatTotal);
    }

    /** @param list<int> $lineAmounts */
    private static function vatPerLine(array $lineAmounts, int $discountCents, int $rate): int
    {
        $shares = Allocation::split($discountCents, $lineAmounts);

        return array_sum(array_map(
            fn (int $amount, int $share) => QuoteLine::vatCents($amount - $share, $rate),
            $lineAmounts,
            $shares,
        ));
    }
}
