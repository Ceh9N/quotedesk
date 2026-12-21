<?php

namespace App\Http\Requests;

use App\Quotes\Discount;
use App\Rules\DiscountText;
use Illuminate\Foundation\Http\FormRequest;

class QuoteDiscountRequest extends FormRequest
{
    public function rules(): array
    {
        // The name differs from the line's field, because both forms share a page.
        return [
            'quote_discount' => ['bail', 'nullable', 'string', new DiscountText($this->route('quote')->totals()->linesCents)],
        ];
    }

    /** Null removes the discount. */
    public function discount(): ?Discount
    {
        return Discount::parse($this->validated('quote_discount') ?? '');
    }
}
