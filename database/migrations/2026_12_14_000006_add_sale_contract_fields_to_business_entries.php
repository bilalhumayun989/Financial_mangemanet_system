<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->text('delivery_schedule')->nullable();
            $table->decimal('brokerage', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropColumn(['delivery_schedule','brokerage']);
        });
    }
};
