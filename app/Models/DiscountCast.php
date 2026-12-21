<?php

namespace App\Models;

use App\Quotes\Discount;
use App\Quotes\DiscountKind;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * One "discount" attribute over the columns discount_kind and discount_value.
 *
 * @implements CastsAttributes<Discount, Discount>
 */
final class DiscountCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Discount
    {
        return isset($attributes['discount_kind'])
            ? new Discount(DiscountKind::from($attributes['discount_kind']), (int) $attributes['discount_value'])
            : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        return ['discount_kind' => $value?->kind->value, 'discount_value' => $value?->value];
    }
}
