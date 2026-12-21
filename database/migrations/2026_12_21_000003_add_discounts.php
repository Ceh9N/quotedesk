<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['quotes', 'quote_items'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('discount_kind', 10)->nullable();
                // Hundredths of a percent or cents, depending on the kind.
                $table->bigInteger('discount_value')->nullable();
            });

            // The first line matters: a CHECK passes on NULL, so a kind without
            // a value would slip through the second one.
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_discount_valid CHECK (
                (discount_kind IS NULL) = (discount_value IS NULL)
                AND (discount_kind IS NULL
                    OR (discount_kind = 'percent' AND discount_value BETWEEN 1 AND 10000)
                    OR (discount_kind = 'amount' AND discount_value BETWEEN 1 AND 99999999))
            )");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            DB::statement("ALTER TABLE {$name} DROP CONSTRAINT {$name}_discount_valid");
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['discount_kind', 'discount_value']));
        }
    }
};
