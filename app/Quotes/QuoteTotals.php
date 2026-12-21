<?php

namespace App\Quotes;

final readonly class QuoteTotals
{
    /** @param list<VatSummary> $vat highest rate first */
    private function __construct(
        public int $netCents,
        public array $vat,
        public int $vatCents,
        public int $grossCents,
    ) {}

    /** @param iterable<QuoteLine> $lines */
    public static function of(iterable $lines, VatRounding $rounding): self
    {
        $net = [];
        $lineVat = [];

        foreach ($lines as $line) {
            $rate = $line->vatRateBps;
            $net[$rate] = ($net[$rate] ?? 0) + $line->netCents();
            $lineVat[$rate] = ($lineVat[$rate] ?? 0) + QuoteLine::vatCents($line->netCents(), $rate);
        }

        krsort($net);

        $vat = [];
        foreach ($net as $rate => $netCents) {
            $vat[] = new VatSummary($rate, $netCents, match ($rounding) {
                VatRounding::PerRate => QuoteLine::vatCents($netCents, $rate),
                VatRounding::PerLine => $lineVat[$rate],
            });
        }

        $netTotal = array_sum($net);
        $vatTotal = array_sum(array_column($vat, 'vatCents'));

        return new self($netTotal, $vat, $vatTotal, $netTotal + $vatTotal);
    }
}
