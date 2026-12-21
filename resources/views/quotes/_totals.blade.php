@use('App\Money\FixedPoint')
@use('App\Quotes\DiscountKind')
<table class="totals">
    @if ($quote->discount)
        <tr><th scope="row">Sum of lines</th><td class="num">{{ $quote->money($totals->linesCents) }}</td></tr>
        <tr>
            <th scope="row">
                Discount{{ $quote->discount->kind === DiscountKind::Percent ? " {$quote->discount}" : '' }}
                @if (($internal ?? false) && $quote->discount->exceeds($totals->linesCents))
                    <small>{{ $quote->discount }} was agreed, but the lines are worth less.</small>
                @endif
            </th>
            <td class="num">−{{ $quote->money($totals->discountCents) }}</td>
        </tr>
    @endif
    <tr><th scope="row">Total without VAT</th><td class="num">{{ $quote->money($totals->netCents) }}</td></tr>
    @foreach ($totals->vat as $vat)
        <tr><th scope="row">VAT {{ FixedPoint::formatShort($vat->rateBps, 2) }}% on {{ FixedPoint::format($vat->netCents, 2, ',') }}</th><td class="num">{{ $quote->money($vat->vatCents) }}</td></tr>
    @endforeach
    <tr class="grand"><th scope="row">Total with VAT</th><td class="num">{{ $quote->money($totals->grossCents) }}</td></tr>
</table>
