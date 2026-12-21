<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Illuminate\Http\RedirectResponse;

class QuoteLinkController extends Controller
{
    /** Also replaces an existing link, which stops working at once. */
    public function store(Quote $quote): RedirectResponse
    {
        $quote->createLink();

        return to_route('quotes.show', $quote)->with('status', 'Client link created.');
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $quote->removeLink();

        return to_route('quotes.show', $quote)->with('status', 'Client link turned off.');
    }
}
