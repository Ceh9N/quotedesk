<?php

/*
 * Rules that depend on the business. The defaults are assumptions, listed in
 * the README. Currency and VAT rounding are copied to each new quote, so a
 * change here never alters the totals of an existing one.
 */

return [

    // Printed next to every amount. Only currencies with two decimals work.
    'currency' => env('QUOTEDESK_CURRENCY', 'EUR'),

    // Percentages offered for a line, separated by commas. The first is the default.
    'vat_rates' => env('QUOTEDESK_VAT_RATES', '21,9,0'),

    // "per_rate" or "per_line", see App\Quotes\VatRounding.
    'vat_rounding' => env('QUOTEDESK_VAT_ROUNDING', 'per_rate'),

    // Who sends the quotes. Details are optional: address, VAT number, phone.
    'company_name' => env('QUOTEDESK_COMPANY_NAME', 'Example Company'),
    'company_details' => env('QUOTEDESK_COMPANY_DETAILS', ''),

    'timezone' => env('QUOTEDESK_TIMEZONE', 'Europe/Amsterdam'),

    // How long a new client link works. Existing links keep their date.
    'link_days' => env('QUOTEDESK_LINK_DAYS', 14),

];
