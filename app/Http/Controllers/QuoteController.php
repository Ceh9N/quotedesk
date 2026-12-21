<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuoteRequest;
use App\Models\Quote;
use App\Pdf\QuotePdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function index(): View
    {
        return view('quotes.index', [
            'quotes' => Quote::with('items')->latest('id')->simplePaginate(25),
        ]);
    }

    public function create(): View
    {
        return view('quotes.form', ['quote' => new Quote]);
    }

    public function store(QuoteRequest $request): RedirectResponse
    {
        $quote = Quote::create($request->validated());

        return to_route('quotes.show', $quote)->with('status', "{$quote->number()} created. Add the first line.");
    }

    public function show(Quote $quote): View
    {
        return view('quotes.show', ['quote' => $quote, 'totals' => $quote->totals()]);
    }

    public function pdf(Quote $quote): Response
    {
        return QuotePdf::download($quote);
    }

    public function edit(Quote $quote): View
    {
        return view('quotes.form', ['quote' => $quote]);
    }

    public function update(QuoteRequest $request, Quote $quote): RedirectResponse
    {
        $quote->update($request->validated());

        return to_route('quotes.show', $quote)->with('status', 'Quote updated.');
    }
}
