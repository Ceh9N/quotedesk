<?php

namespace App\Rules;

use App\Money\FixedPoint;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A plain decimal such as 1250.50, with limits given as scaled integers. */
final readonly class DecimalBetween implements ValidationRule
{
    public function __construct(private int $scale, private int $min, private int $max) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parsed = FixedPoint::parse((string) $value, $this->scale);

        if ($parsed === null) {
            // A comma is refused, not guessed: "1,250" means two different numbers in Europe.
            $fail("Write the :attribute as digits with a point and up to {$this->scale} decimals, for example 1250.50.");
        } elseif ($parsed < $this->min || $parsed > $this->max) {
            $fail(sprintf(
                'The :attribute must be between %s and %s.',
                FixedPoint::formatShort($this->min, $this->scale),
                FixedPoint::format($this->max, $this->scale, ' '),
            ));
        }
    }
}
