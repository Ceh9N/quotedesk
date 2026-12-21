{{-- The quote as the client sees it, on the page and in the PDF. Tables only: the PDF engine has no flexbox or grid. --}}
@use('App\Money\FixedPoint')
@use('App\Quotes\QuoteSettings')
<p class="sender"><strong>{{ QuoteSettings::companyName() }}</strong>@if (QuoteSettings::companyDetails())<br>{{ QuoteSettings::companyDetails() }}@endif</p>
<h1>Quote {{ $quote->number() }}</h1>
<table class="facts">
    <tr><th>For</th><td>{{ $quote->client_name }}</td></tr>
    <tr><th>Subject</th><td>{{ $quote->title }}</td></tr>
    <tr><th>Date</th><td>{{ $quote->created_at->timezone(QuoteSettings::timezone())->format('j F Y') }}</td></tr>
</table>
<div class="scroll">
    <table class="lines">
        <thead><tr><th>Description</th><th class="num">Quantity</th><th class="num">Unit price</th><th class="num">VAT</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach ($quote->items as $item)
            <tr>@include('quotes._line')</tr>
        @endforeach
        </tbody>
    </table>
</div>
@include('quotes._totals')
