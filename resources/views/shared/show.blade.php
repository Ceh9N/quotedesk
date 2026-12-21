@use('App\Quotes\QuoteSettings')
<x-client-layout :title="'Quote '.$quote->number()">
    <div class="sheet document">@include('shared._document')</div>
    <div class="heading after">
        <p>This page is open until {{ $quote->link_expires_at->timezone(QuoteSettings::timezone())->format('j F Y, H:i T') }}.</p>
        <a class="button" href="{{ route('shared.pdf', $quote->link_token) }}">Download PDF</a>
    </div>
</x-client-layout>
