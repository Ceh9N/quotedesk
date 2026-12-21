@use('App\Money\FixedPoint')
@use('App\Quotes\DiscountKind')
{{-- The roles keep this a table for screen readers when the styles stack its cells. --}}
<td role="cell" class="what">
    {{ $item->description }}
    @if ($item->discount)
        <small>Discount {{ $item->discount }}{{ $item->discount->kind === DiscountKind::Percent ? ' of '.FixedPoint::format($item->toLine()->fullCents(), 2, ',') : '' }}</small>
    @endif
</td>
<td role="cell" class="num qty">{{ FixedPoint::formatShort($item->quantity_milli, 3, ',') }} {{ $item->unit }}</td>
<td role="cell" class="num price">{{ FixedPoint::format($item->unit_price_cents, 2, ',') }}</td>
<td role="cell" class="num vat">{{ FixedPoint::formatShort($item->vat_rate_bps, 2) }}%</td>
<td role="cell" class="num amount">{{ FixedPoint::format($item->toLine()->netCents(), 2, ',') }}</td>
