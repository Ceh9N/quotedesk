@use('App\Quotes\QuoteSettings')
<x-client-layout :title="'Quote '.$quote->number()">
    <div class="card">@include('shared._document')</div>
    <p><a class="button" href="{{ route('shared.pdf', $quote->link_token) }}">Download PDF</a></p>
    <p>This page is open until {{ $quote->link_expires_at->timezone(QuoteSettings::timezone())->format('j F Y, H:i T') }}.</p>
</x-client-layout>
