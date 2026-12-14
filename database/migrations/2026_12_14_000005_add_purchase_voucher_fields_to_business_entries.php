<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->string('commission_account', 100)->nullable();
            $table->string('commission_pb', 100)->nullable();
            $table->string('invoice_name', 150)->nullable();
            $table->string('sold_to', 150)->nullable();
            $table->boolean('invoice_sold')->default(false);
            $table->decimal('invoice_rate_percent', 7, 2)->nullable();
            $table->decimal('it_amount', 14, 2)->nullable();
            $table->decimal('it_received_amount', 14, 2)->nullable();
            $table->boolean('freight')->default(false);
            $table->decimal('invoice_rate', 14, 2)->nullable();
            $table->decimal('invoice_received_amount', 14, 2)->nullable();
            $table->date('invoice_sale_date')->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('bilty_amount', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropColumn(['commission_account','commission_pb','invoice_name','sold_to','invoice_sold','invoice_rate_percent','it_amount','it_received_amount','freight','invoice_rate','invoice_received_amount','invoice_sale_date','remarks','bilty_amount']);
        });
    }
};
