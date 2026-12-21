@use('App\Money\FixedPoint')
<x-layout :title="$quote->number()">
    <div class="heading">
        <div>
            <h1>{{ $quote->number() }} · {{ $quote->title }}</h1>
            <p>{{ $quote->client_name }}</p>
        </div>
        <a href="{{ route('quotes.edit', $quote) }}">Edit client and title</a>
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
                        <td>{{ $item->description }}</td>
                        <td class="num">{{ FixedPoint::formatShort($item->quantity_milli, 3, ',') }} {{ $item->unit }}</td>
                        <td class="num">{{ FixedPoint::format($item->unit_price_cents, 2, ',') }}</td>
                        <td class="num">{{ FixedPoint::formatShort($item->vat_rate_bps, 2) }}%</td>
                        <td class="num">{{ FixedPoint::format($item->toLine()->netCents(), 2, ',') }}</td>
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
        <dl class="card totals">
            <div><dt>Total without VAT</dt><dd>{{ $quote->money($totals->netCents) }}</dd></div>
            @foreach ($totals->vat as $vat)
                <div><dt>VAT {{ FixedPoint::formatShort($vat->rateBps, 2) }}% on {{ FixedPoint::format($vat->netCents, 2, ',') }}</dt><dd>{{ $quote->money($vat->vatCents) }}</dd></div>
            @endforeach
            <div class="grand"><dt>Total with VAT</dt><dd>{{ $quote->money($totals->grossCents) }}</dd></div>
        </dl>
    @endif

    <h2>Add a line</h2>
    <form class="card" method="post" action="{{ route('quotes.items.store', $quote) }}">
        @csrf
        @include('items._fields', ['item' => null])
        <button>Add line</button>
    </form>
</x-layout>
