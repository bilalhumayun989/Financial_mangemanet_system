<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->index();
            $table->boolean('confirmation_override')->default(false);
            $table->text('confirmation_warning')->nullable();
        });

        DB::table('business_entries')
            ->whereIn('page', ['sale-voucher', 'delivery-order'])
            ->where('posted', true)
            ->update(['confirmed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropColumn(['confirmed_at', 'confirmation_override', 'confirmation_warning']);
        });
    }
};
