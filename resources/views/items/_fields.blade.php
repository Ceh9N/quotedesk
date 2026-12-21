@use('App\Http\Requests\QuoteItemRequest')
@use('App\Money\FixedPoint')
<x-field name="description" label="Description" maxlength="200" :value="$item?->description" />
<div class="row">
    <x-field name="quantity" label="Quantity" inputmode="decimal" :value="$item ? FixedPoint::formatShort($item->quantity_milli, 3) : '1'" />
    <x-field name="unit" label="Unit" maxlength="20" :value="$item->unit ?? 'pcs'" />
    <x-field name="unit_price" label="Unit price" hint="{{ $quote->currency }}, without VAT" inputmode="decimal" :value="$item ? FixedPoint::format($item->unit_price_cents, 2) : ''" />
    <div class="field">
        <label for="vat_rate_bps">VAT</label>
        <select id="vat_rate_bps" name="vat_rate_bps" @error('vat_rate_bps') aria-invalid="true" aria-describedby="vat_rate_bps-error" @enderror>
            @foreach (QuoteItemRequest::vatRates($item) as $rate)
                <option value="{{ $rate }}" @selected((string) $rate === old('vat_rate_bps', (string) $item?->vat_rate_bps))>{{ FixedPoint::formatShort($rate, 2) }}%</option>
            @endforeach
        </select>
        @error('vat_rate_bps')<p class="error" id="vat_rate_bps-error">{{ $message }}</p>@enderror
    </div>
    <x-field name="discount" label="Discount" hint="Optional: 10% or 25.00" maxlength="20" :value="$item?->discount" />
</div>
