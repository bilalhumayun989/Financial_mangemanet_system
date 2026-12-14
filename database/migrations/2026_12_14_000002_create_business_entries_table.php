<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_entries', function (Blueprint $table) {
            $table->id(); $table->string('page')->index(); $table->date('entry_date')->index(); $table->string('reference')->nullable()->index();
            $table->foreignId('party_id')->nullable()->constrained()->nullOnDelete(); $table->string('entry_type')->nullable();
            $table->string('description'); $table->decimal('quantity', 14, 3)->nullable(); $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('amount', 14, 2)->default(0); $table->text('notes')->nullable(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('business_entries'); }
};
