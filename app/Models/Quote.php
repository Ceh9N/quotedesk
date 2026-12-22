<?php

namespace App\Models;

use App\Money\FixedPoint;
use App\Quotes\QuoteSettings;
use App\Quotes\QuoteTotals;
use App\Quotes\VatRounding;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quote extends Model
{
    protected $fillable = ['client_name', 'title', 'discount'];

    protected function casts(): array
    {
        return ['vat_rounding' => VatRounding::class, 'discount' => DiscountCast::class, 'link_expires_at' => 'immutable_datetime', 'is_simulated' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Copied once, so later configuration changes leave this quote alone.
        static::creating(function (Quote $quote) {
            $quote->currency ??= QuoteSettings::currency();
            $quote->vat_rounding ??= QuoteSettings::vatRounding();
        });
    }

    /** @return HasMany<QuoteItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('id');
    }

    /** Derived from the key, so two quotes created at once never share a number. */
    public function number(): string
    {
        return sprintf('Q-%04d', $this->id);
    }

    /** Always calculated from the items, so it cannot disagree with them. */
    public function totals(): QuoteTotals
    {
        return QuoteTotals::of($this->items->map->toLine(), $this->vat_rounding, $this->discount);
    }

    /** Any earlier link stops working, because a quote has only one. */
    public function createLink(): void
    {
        $this->forceFill([
            'link_token' => Str::random(40),
            'link_expires_at' => now()->addDays(QuoteSettings::linkDays()),
        ])->save();
    }

    public function removeLink(): void
    {
        $this->forceFill(['link_token' => null, 'link_expires_at' => null])->save();
    }

    public function hasOpenLink(): bool
    {
        return $this->link_expires_at?->isFuture() ?? false;
    }

    public function money(int $cents): string
    {
        return $this->currency.' '.FixedPoint::format($cents, 2, ',');
    }
}
