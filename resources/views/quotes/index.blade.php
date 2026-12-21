<x-layout title="Quotes">
    <div class="heading">
        <h1>Quotes</h1>
        <a class="button" href="{{ route('quotes.create') }}">New quote</a>
    </div>
    @if ($quotes->isEmpty())
        <p class="card">No quotes yet.</p>
    @else
        <div class="card scroll">
            <table>
                <thead><tr><th>Number</th><th>Client</th><th>For</th><th class="num">Total with VAT</th></tr></thead>
                <tbody>
                @foreach ($quotes as $quote)
                    <tr>
                        <td><a href="{{ route('quotes.show', $quote) }}">{{ $quote->number() }}</a></td>
                        <td>{{ $quote->client_name }}</td>
                        <td>{{ $quote->title }}</td>
                        <td class="num">{{ $quote->money($quote->totals()->grossCents) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($quotes->hasPages())
            <nav class="pages" aria-label="Pages">
                @if ($quotes->previousPageUrl())<a href="{{ $quotes->previousPageUrl() }}">Newer</a>@endif
                @if ($quotes->nextPageUrl())<a href="{{ $quotes->nextPageUrl() }}">Older</a>@endif
            </nav>
        @endif
    @endif
</x-layout>
