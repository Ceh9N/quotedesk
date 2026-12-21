<?php

namespace App\Quotes;

/** All lines of a quote that share one VAT rate. */
final readonly class VatSummary
{
    public function __construct(
        public int $rateBps,
        public int $netCents,
        public int $vatCents,
    ) {}
}
