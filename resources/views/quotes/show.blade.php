@use('App\Money\FixedPoint')
@use('App\Quotes\DiscountKind')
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
                        <td>
                            {{ $item->description }}
                            @if ($item->discount)
                                <small>Discount {{ $item->discount }}{{ $item->discount->kind === DiscountKind::Percent ? ' of '.FixedPoint::format($item->toLine()->fullCents(), 2, ',') : '' }}</small>
                            @endif
                        </td>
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
            @if ($quote->discount)
                <div><dt>Sum of lines</dt><dd>{{ $quote->money($totals->linesCents) }}</dd></div>
                <div>
                    <dt>
                        Discount{{ $quote->discount->kind === DiscountKind::Percent ? " {$quote->discount}" : '' }}
                        @if ($quote->discount->exceeds($totals->linesCents))
                            <small>{{ $quote->discount }} was agreed, but the lines are worth less.</small>
                        @endif
                    </dt>
                    <dd>−{{ $quote->money($totals->discountCents) }}</dd>
                </div>
            @endif
            <div><dt>Total without VAT</dt><dd>{{ $quote->money($totals->netCents) }}</dd></div>
            @foreach ($totals->vat as $vat)
                <div><dt>VAT {{ FixedPoint::formatShort($vat->rateBps, 2) }}% on {{ FixedPoint::format($vat->netCents, 2, ',') }}</dt><dd>{{ $quote->money($vat->vatCents) }}</dd></div>
            @endforeach
            <div class="grand"><dt>Total with VAT</dt><dd>{{ $quote->money($totals->grossCents) }}</dd></div>
        </dl>
        <form class="card inline" method="post" action="{{ route('quotes.discount', $quote) }}">
            @csrf
            @method('PUT')
            <x-field name="quote_discount" label="Discount on the whole quote, 10% or 25.00" maxlength="20" :value="$quote->discount" />
            <button>Save discount</button>
        </form>
    @endif

    <h2>Add a line</h2>
    <form class="card" method="post" action="{{ route('quotes.items.store', $quote) }}">
        @csrf
        @include('items._fields', ['item' => null])
        <button>Add line</button>
    </form>
</x-layout>
