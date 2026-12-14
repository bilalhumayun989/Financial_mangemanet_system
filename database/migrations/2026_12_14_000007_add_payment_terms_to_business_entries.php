<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_entries', fn (Blueprint $table) => $table->string('payment_terms', 100)->nullable());
    }

    public function down(): void
    {
        Schema::table('business_entries', fn (Blueprint $table) => $table->dropColumn('payment_terms'));
    }
};
