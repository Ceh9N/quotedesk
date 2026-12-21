<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuoteDiscountRequest;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;

class QuoteDiscountController extends Controller
{
    public function __invoke(QuoteDiscountRequest $request, Quote $quote): RedirectResponse
    {
        $discount = $request->discount();
        $quote->update(['discount' => $discount]);

        return to_route('quotes.show', $quote)
            ->with('status', $discount ? "Discount of {$discount} saved." : 'The quote has no discount.');
    }
}
