<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->foreignId('broker_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('voucher_number', 60)->nullable()->index();
            $table->string('contract_number', 60)->nullable();
            $table->string('delivery_order_number', 60)->nullable();
            $table->date('due_date')->nullable();
            $table->string('booking_ref', 60)->nullable();
            $table->string('inventory_number', 60)->nullable();
            $table->string('quality_code', 40)->nullable();
            $table->string('line_narration', 200)->nullable();
            $table->decimal('tax_percent', 7, 2)->nullable();
            $table->decimal('tax_rate', 14, 2)->nullable();
            $table->decimal('sales_tax', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('broker_id');
            $table->dropColumn(['voucher_number','contract_number','delivery_order_number','due_date','booking_ref','inventory_number','quality_code','line_narration','tax_percent','tax_rate','sales_tax']);
        });
    }
};
