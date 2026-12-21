@use('App\Money\FixedPoint')
@use('App\Quotes\DiscountKind')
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
