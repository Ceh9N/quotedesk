<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('client_name', 120);
            $table->string('title', 160);
            $table->char('currency', 3);
            $table->string('vat_rounding', 10);
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE quotes ADD CONSTRAINT quotes_vat_rounding_known CHECK (vat_rounding IN ('per_rate', 'per_line'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
