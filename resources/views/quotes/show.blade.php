@use('App\Quotes\QuoteSettings')
<x-layout :title="$quote->number()">
    <div class="heading">
        <div>
            <h1>{{ $quote->number() }} · {{ $quote->title }}</h1>
            <p>{{ $quote->client_name }}</p>
        </div>
        <div class="tools">
            <a href="{{ route('quotes.edit', $quote) }}">Edit client and title</a>
            <a href="{{ route('quotes.pdf', $quote) }}">Download PDF</a>
        </div>
    </div>

    @if ($quote->items->isEmpty())
        <p class="card">This quote has no lines yet.</p>
    @else
        <div class="card scroll">
            <table>
                <thead><tr><th>Description</th><th class="num">Quantity</th><th class="num">Unit price</th><th class="num">VAT</th><th class="num">Amount</th><th><span class="hidden">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($quote->items as $item)
                    <tr>
                        @include('quotes._line')
                        <td class="actions">
                            <a href="{{ route('quotes.items.edit', [$quote, $item]) }}" aria-label="Edit {{ $item->description }}">Edit</a>
                            <form method="post" action="{{ route('quotes.items.destroy', [$quote, $item]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="link" aria-label="Remove {{ $item->description }}">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card">@include('quotes._totals', ['internal' => true])</div>
        <form class="card inline" method="post" action="{{ route('quotes.discount', $quote) }}">
            @csrf
            @method('PUT')
            <x-field name="quote_discount" label="Discount on the whole quote, 10% or 25.00" maxlength="20" :value="$quote->discount" />
            <button>Save discount</button>
        </form>

        <h2>Client link</h2>
        <div class="card">
            @if ($quote->hasOpenLink())
                <div class="field">
                    <label for="client_link">Anyone with this link can read the quote</label>
                    <input id="client_link" readonly value="{{ route('shared.show', $quote->link_token) }}">
                </div>
                <p>Open until {{ $quote->link_expires_at->timezone(QuoteSettings::timezone())->format('j F Y, H:i T') }}. The client always sees the current version of the quote.</p>
            @else
                <p>{{ $quote->link_token ? 'The last link has expired.' : 'There is no link yet.' }} A new one works for {{ QuoteSettings::linkDays() }} days.</p>
            @endif
            <div class="tools">
                <form method="post" action="{{ route('quotes.link.store', $quote) }}">
                    @csrf
                    <button>{{ $quote->hasOpenLink() ? 'Replace link' : 'Create link' }}</button>
                </form>
                @if ($quote->hasOpenLink())
                    <form method="post" action="{{ route('quotes.link.destroy', $quote) }}">
                        @csrf
                        @method('DELETE')
                        <button class="link">Turn off</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <h2>Add a line</h2>
    <form class="card" method="post" action="{{ route('quotes.items.store', $quote) }}">
        @csrf
        @include('items._fields', ['item' => null])
        <button>Add line</button>
    </form>
</x-layout>
