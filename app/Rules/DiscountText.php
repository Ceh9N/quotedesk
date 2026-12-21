<?php

namespace App\Rules;

use App\Money\FixedPoint;
use App\Quotes\Discount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class DiscountText implements ValidationRule
{
    /** @param ?int $baseCents what the discount is taken from, or null when that is not known */
    public function __construct(private ?int $baseCents) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $discount = Discount::parse((string) $value);

        if ($discount === null) {
            $fail('Write the discount as a percentage up to 100%, for example 10%, or as an amount, for example 25.00.');
        } elseif ($this->baseCents !== null && $discount->exceeds($this->baseCents)) {
            $fail('The discount cannot be more than '.FixedPoint::format($this->baseCents, 2, ',').'.');
        }
    }
}
