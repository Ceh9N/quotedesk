<?php

namespace App\Quotes;

/** Where VAT is rounded to a cent. The two can differ by a few cents on one quote. */
enum VatRounding: string
{
    /** Once for each VAT rate, on the sum of its lines. */
    case PerRate = 'per_rate';

    /** On every line, then summed. */
    case PerLine = 'per_line';
}
