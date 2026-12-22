@use('App\Quotes\QuoteSettings')
<x-layout title="Quotes">
    <div class="heading">
        <div><h1>Quotes</h1></div>
        @if ($quotes->isNotEmpty())<a class="button" href="{{ route('quotes.create') }}">New quote</a>@endif
    </div>
    @if ($quotes->isEmpty())
        <div class="sheet empty">
            <h2>No quotes yet.</h2>
            <p>Start with the client and the work. Add prices next, then send a PDF or a link.</p>
            <a class="button" href="{{ route('quotes.create') }}">New quote</a>
        </div>
    @else
        <div class="sheet">
            <table class="rows quotes" role="table" aria-label="Quotes">
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader">Number</th>
                        <th role="columnheader">Client</th>
                        <th role="columnheader">For</th>
                        <th role="columnheader">Client link</th>
                        <th role="columnheader" class="num">Total with VAT</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                @foreach ($quotes as $quote)
                    <tr role="row">
                        <td role="cell" class="id"><a href="{{ route('quotes.show', $quote) }}">{{ $quote->number() }}</a>@if ($quote->is_simulated) <span class="tag">Demo</span>@endif</td>
                        <td role="cell">{{ $quote->client_name }}</td>
                        <td role="cell">{{ $quote->title }}</td>
                        <td role="cell" class="link">
                            @if ($quote->hasOpenLink())
                                Open until {{ $quote->link_expires_at->timezone(QuoteSettings::timezone())->format('j M Y') }}
                            @else
                                {{ $quote->link_token ? 'Link expired' : 'No link' }}
                            @endif
                        </td>
                        <td role="cell" class="num amount">{{ $quote->money($quote->totals()->grossCents) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($quotes->hasPages())
            <nav class="pages" aria-label="Pages">
                @if ($quotes->previousPageUrl())<a class="button second" href="{{ $quotes->previousPageUrl() }}">Newer</a>@endif
                @if ($quotes->nextPageUrl())<a class="button second" href="{{ $quotes->nextPageUrl() }}">Older</a>@endif
            </nav>
        @endif
    @endif
</x-layout>
