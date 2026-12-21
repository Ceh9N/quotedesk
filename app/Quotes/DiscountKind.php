<?php

namespace App\Quotes;

enum DiscountKind: string
{
    /** Hundredths of a percent. */
    case Percent = 'percent';

    /** Cents, without VAT. */
    case Amount = 'amount';
}
