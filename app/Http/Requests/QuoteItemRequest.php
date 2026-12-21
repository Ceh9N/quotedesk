<?php

namespace App\Http\Requests;

use App\Models\QuoteItem;
use App\Money\FixedPoint;
use App\Quotes\Discount;
use App\Quotes\QuoteLine;
use App\Quotes\QuoteSettings;
use App\Rules\DecimalBetween;
use App\Rules\DiscountText;
use App\Rules\PlainLine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuoteItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'description' => ['bail', 'required', 'string', new PlainLine, 'max:200'],
            'unit' => ['bail', 'required', 'string', new PlainLine, 'max:20'],
            'quantity' => ['bail', 'required', 'string', new DecimalBetween(3, 1, 999_999_999)],
            'unit_price' => ['bail', 'required', 'string', new DecimalBetween(2, 0, 99_999_999)],
            'vat_rate_bps' => ['bail', 'required', 'string', Rule::in(self::vatRates($this->route('item')))],
            'discount' => ['bail', 'nullable', 'string', new DiscountText($this->fullCents())],
        ];
    }

    public function attributes(): array
    {
        return ['unit_price' => 'unit price', 'vat_rate_bps' => 'VAT rate'];
    }

    /** The validated input as the integers the database stores. */
    public function toItem(): array
    {
        $input = $this->validated();

        return [
            'description' => $input['description'],
            'unit' => $input['unit'],
            'quantity_milli' => FixedPoint::parse($input['quantity'], 3),
            'unit_price_cents' => FixedPoint::parse($input['unit_price'], 2),
            'vat_rate_bps' => (int) $input['vat_rate_bps'],
            'discount' => Discount::parse($input['discount'] ?? ''),
        ];
    }

    /** Line amount before the discount, or null while quantity or price is not a number. */
    private function fullCents(): ?int
    {
        [$quantity, $price] = [$this->input('quantity'), $this->input('unit_price')];
        $quantity = is_string($quantity) ? FixedPoint::parse($quantity, 3) : null;
        $price = is_string($price) ? FixedPoint::parse($price, 2) : null;

        return $quantity === null || $price === null ? null : (new QuoteLine($quantity, $price, 0))->fullCents();
    }

    /**
     * Rates to choose from. A line keeps its own rate after that rate leaves
     * the configuration, so editing the description does not change its VAT.
     *
     * @return list<int>
     */
    public static function vatRates(?QuoteItem $item = null): array
    {
        $rates = QuoteSettings::vatRatesBps();

        if ($item !== null) {
            $rates[] = $item->vat_rate_bps;
        }

        return array_values(array_unique($rates));
    }
}
