<?php

namespace App\Quotes;

use App\Money\FixedPoint;

final readonly class QuoteLine
{
    public function __construct(
        public int $quantityMilli,
        public int $unitPriceCents,
        public int $vatRateBps,
    ) {}

    /** Line amount without VAT. A line is always rounded, because it is printed. */
    public function netCents(): int
    {
        return FixedPoint::multiplyDivide($this->quantityMilli, $this->unitPriceCents, 1000);
    }

    public static function vatCents(int $netCents, int $vatRateBps): int
    {
        return FixedPoint::multiplyDivide($netCents, $vatRateBps, 10_000);
    }
}
