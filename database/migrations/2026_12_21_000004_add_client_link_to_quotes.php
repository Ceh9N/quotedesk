<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            // Kept readable, so the link can be copied again. It opens nothing
            // that a reader of this table does not already see.
            $table->string('link_token', 40)->nullable()->unique();
            $table->timestampTz('link_expires_at')->nullable();
        });

        DB::statement('ALTER TABLE quotes ADD CONSTRAINT quotes_link_always_expires
            CHECK ((link_token IS NULL) = (link_expires_at IS NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE quotes DROP CONSTRAINT quotes_link_always_expires');
        Schema::table('quotes', fn (Blueprint $table) => $table->dropColumn(['link_token', 'link_expires_at']));
    }
};
