<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->index()->constrained()->cascadeOnDelete();
            $table->string('description', 200);
            $table->string('unit', 20);
            // Integers only: thousandths of a unit, cents and hundredths of a percent.
            $table->bigInteger('quantity_milli');
            $table->bigInteger('unit_price_cents');
            $table->integer('vat_rate_bps');
            $table->timestampsTz();
        });

        // The same limits as QuoteItemRequest, for writes that bypass the form.
        DB::statement('ALTER TABLE quote_items
            ADD CONSTRAINT quote_items_quantity_range CHECK (quantity_milli BETWEEN 1 AND 999999999),
            ADD CONSTRAINT quote_items_unit_price_range CHECK (unit_price_cents BETWEEN 0 AND 99999999),
            ADD CONSTRAINT quote_items_vat_rate_range CHECK (vat_rate_bps BETWEEN 0 AND 10000)');
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_items');
    }
};
