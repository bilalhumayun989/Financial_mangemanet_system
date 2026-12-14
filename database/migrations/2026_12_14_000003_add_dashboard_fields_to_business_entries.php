<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->string('yarn_type')->nullable()->after('description');
            $table->boolean('lifted')->default(false)->after('amount');
        });
    }
    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropColumn(['yarn_type','lifted']);
        });
    }
};
