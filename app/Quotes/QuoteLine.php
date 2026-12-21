<?php

namespace App\Quotes;

use App\Money\FixedPoint;

final readonly class QuoteLine
{
    public function __construct(
        public int $quantityMilli,
        public int $unitPriceCents,
        public int $vatRateBps,
        public ?Discount $discount = null,
    ) {}

    /** Quantity times price. Always rounded to a cent, because it is printed. */
    public function fullCents(): int
    {
        return FixedPoint::multiplyDivide($this->quantityMilli, $this->unitPriceCents, 1000);
    }

    public function discountCents(): int
    {
        return $this->discount?->centsOff($this->fullCents()) ?? 0;
    }

    /** Line amount after its own discount, without VAT. */
    public function netCents(): int
    {
        return $this->fullCents() - $this->discountCents();
    }

    public static function vatCents(int $netCents, int $vatRateBps): int
    {
        return FixedPoint::multiplyDivide($netCents, $vatRateBps, 10_000);
    }
}
