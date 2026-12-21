<?php

namespace App\Quotes;

use App\Money\FixedPoint;

/** A discount on one line or on a whole quote, always taken before VAT. */
final readonly class Discount
{
    private const LIMITS = ['percent' => 10_000, 'amount' => 99_999_999];

    public function __construct(public DiscountKind $kind, public int $value) {}

    /** Reads "10%" as a percentage and "25.00" as an amount. Returns null for anything else. */
    public static function parse(string $text): ?self
    {
        $kind = str_ends_with($text, '%') ? DiscountKind::Percent : DiscountKind::Amount;
        $value = FixedPoint::parse($kind === DiscountKind::Percent ? rtrim(substr($text, 0, -1)) : $text, 2);

        return $value === null || $value < 1 || $value > self::LIMITS[$kind->value]
            ? null
            : new self($kind, $value);
    }

    /** The same text parse() reads. */
    public function __toString(): string
    {
        return match ($this->kind) {
            DiscountKind::Percent => FixedPoint::formatShort($this->value, 2).'%',
            DiscountKind::Amount => FixedPoint::format($this->value, 2),
        };
    }

    /** Never more than the base, so an amount cannot go below zero. */
    public function centsOff(int $baseCents): int
    {
        return match ($this->kind) {
            DiscountKind::Percent => FixedPoint::multiplyDivide($baseCents, $this->value, 10_000),
            DiscountKind::Amount => min($this->value, $baseCents),
        };
    }

    /** True for an amount larger than what it is taken from. */
    public function exceeds(int $baseCents): bool
    {
        return $this->kind === DiscountKind::Amount && $this->value > $baseCents;
    }
}
