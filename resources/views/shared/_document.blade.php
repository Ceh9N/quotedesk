{{-- The quote as the client sees it, on the page and in the PDF. Tables only: the PDF engine has no flexbox or grid. --}}
@use('App\Quotes\QuoteSettings')
<p class="sender"><strong>{{ QuoteSettings::companyName() }}</strong>@if (QuoteSettings::companyDetails())<br>{{ QuoteSettings::companyDetails() }}@endif</p>
<h1>Quote {{ $quote->number() }}</h1>
<table class="facts">
    <tr><th scope="row">For</th><td>{{ $quote->client_name }}</td></tr>
    <tr><th scope="row">Subject</th><td>{{ $quote->title }}</td></tr>
    <tr><th scope="row">Date</th><td>{{ $quote->created_at->timezone(QuoteSettings::timezone())->format('j F Y') }}</td></tr>
</table>
@include('quotes._lines')
@include('quotes._totals')
