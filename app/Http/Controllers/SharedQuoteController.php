<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Pdf\QuotePdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** What a client sees. Reached only with a link that has not expired. */
class SharedQuoteController extends Controller
{
    public function show(string $token): View
    {
        $quote = $this->open($token);

        return view('shared.show', ['quote' => $quote, 'totals' => $quote->totals()]);
    }

    public function pdf(string $token): Response
    {
        return QuotePdf::download($this->open($token));
    }

    private function open(string $token): Quote
    {
        $quote = Quote::where('link_token', $token)->firstOrFail();

        abort_unless($quote->hasOpenLink(), 410);

        return $quote;
    }
}
