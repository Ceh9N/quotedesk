<?php

namespace App\Models;

use App\Quotes\QuoteLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    protected $fillable = ['description', 'unit', 'quantity_milli', 'unit_price_cents', 'vat_rate_bps', 'discount'];

    protected function casts(): array
    {
        return [
            'quantity_milli' => 'integer',
            'unit_price_cents' => 'integer',
            'vat_rate_bps' => 'integer',
            'discount' => DiscountCast::class,
        ];
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function toLine(): QuoteLine
    {
        return new QuoteLine($this->quantity_milli, $this->unit_price_cents, $this->vat_rate_bps, $this->discount);
    }
}
