<x-layout :title="$quote->exists ? 'Edit '.$quote->number() : 'New quote'">
    <p class="back"><a href="{{ $quote->exists ? route('quotes.show', $quote) : route('quotes.index') }}">Back to {{ $quote->exists ? $quote->number() : 'quotes' }}</a></p>
    <div class="heading"><div><h1>{{ $quote->exists ? 'Edit '.$quote->number() : 'New quote' }}</h1></div></div>
    <form class="sheet" method="post" action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store') }}">
        @csrf
        @if ($quote->exists) @method('PUT') @endif
        <x-field name="client_name" label="Client" maxlength="120" :value="$quote->client_name" />
        <x-field name="title" label="What the quote is for" maxlength="160" :value="$quote->title" />
        <button>{{ $quote->exists ? 'Save quote' : 'Create quote' }}</button>
    </form>
</x-layout>
