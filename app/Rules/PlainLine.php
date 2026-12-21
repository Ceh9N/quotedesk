<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** One line of valid UTF-8. PostgreSQL refuses NUL bytes and broken encoding. */
final class PlainLine implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (preg_match('/^\P{Cc}*$/Du', (string) $value) !== 1) {
            $fail('The :attribute contains characters that cannot be saved.');
        }
    }
}
