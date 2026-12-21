<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuoteItemRequest;
use App\Models\Quote;
use App\Models\QuoteItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class QuoteItemController extends Controller
{
    public function store(QuoteItemRequest $request, Quote $quote): RedirectResponse
    {
        $quote->items()->create($request->toItem());

        // Opens at the empty form, ready for the next line.
        return to_route('quotes.show', $quote)->withFragment('description')->with('status', 'Line added.');
    }

    public function edit(Quote $quote, QuoteItem $item): View
    {
        return view('items.edit', ['quote' => $quote, 'item' => $item]);
    }

    public function update(QuoteItemRequest $request, Quote $quote, QuoteItem $item): RedirectResponse
    {
        $item->update($request->toItem());

        return to_route('quotes.show', $quote)->with('status', 'Line updated.');
    }

    public function destroy(Quote $quote, QuoteItem $item): RedirectResponse
    {
        $item->delete();

        return to_route('quotes.show', $quote)->with('status', "Line \"{$item->description}\" removed.");
    }
}
