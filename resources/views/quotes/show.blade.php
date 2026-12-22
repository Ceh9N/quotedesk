@use('App\Quotes\QuoteSettings')
<x-layout :title="$quote->number()">
    <div class="heading">
        <div>
            <h1><span class="number">{{ $quote->number() }}@if ($quote->is_simulated) <span class="tag">Demo</span>@endif</span> {{ $quote->title }}</h1>
            <p>For {{ $quote->client_name }}</p>
        </div>
        <div class="tools">
            <a class="button second" href="{{ route('quotes.edit', $quote) }}">Edit client and title</a>
            @if ($quote->items->isNotEmpty())<a class="button second" href="{{ route('quotes.pdf', $quote) }}">Download PDF</a>@endif
        </div>
    </div>

    <div class="columns">
        <div>
            @if ($quote->items->isEmpty())
                <div class="sheet empty">
                    <h2>This quote has no lines yet.</h2>
                    <p>Add the first one below. Totals, discount and the client link appear after that.</p>
                </div>
            @else
                <div class="sheet">@include('quotes._lines', ['editable' => true])</div>
            @endif

            <form class="sheet" method="post" action="{{ route('quotes.items.store', $quote) }}">
                <h2>Add a line</h2>
                @csrf
                @include('items._fields', ['item' => null])
                <button>Add line</button>
            </form>
        </div>

        @if ($quote->items->isNotEmpty())
            <div>
                <section class="sheet">
                    <h2>Totals</h2>
                    @include('quotes._totals', ['internal' => true])
                    <form method="post" action="{{ route('quotes.discount', $quote) }}">
                        @csrf
                        @method('PUT')
                        <x-field name="quote_discount" label="Discount on the whole quote" maxlength="20" hint="Optional: 10% or 25.00" :value="$quote->discount" />
                        <button class="second">Save discount</button>
                    </form>
                </section>

                <section class="sheet copy">
                    <h2>Client link</h2>
                    @if ($quote->hasOpenLink())
                        <div class="field">
                            <label for="client_link">Anyone with this link can read the quote</label>
                            <input id="client_link" readonly value="{{ route('shared.show', $quote->link_token) }}">
                        </div>
                        <p>Open until {{ $quote->link_expires_at->timezone(QuoteSettings::timezone())->format('j F Y, H:i T') }}. The client always sees the current version of the quote.</p>
                        <div class="tools">
                            <a class="button" href="{{ route('shared.show', $quote->link_token) }}">See client page</a>
                            <details class="confirm">
                                <summary>Replace or turn off</summary>
                                <p class="hint">The current link stops working at once.</p>
                                <div class="tools">
                                    <form method="post" action="{{ route('quotes.link.store', $quote) }}">
                                        @csrf
                                        <button class="second">Replace link</button>
                                    </form>
                                    <form method="post" action="{{ route('quotes.link.destroy', $quote) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger">Turn off</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    @else
                        <p>{{ $quote->link_token ? 'The last link has expired.' : 'There is no link yet.' }} A new one works for {{ QuoteSettings::linkDays() }} days.</p>
                        <form method="post" action="{{ route('quotes.link.store', $quote) }}">
                            @csrf
                            <button>Create link</button>
                        </form>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-layout>
