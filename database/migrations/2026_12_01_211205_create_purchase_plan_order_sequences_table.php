<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('purchase_plan_order_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('company');
            $table->string('document_type');
            $table->unsignedSmallInteger('sequence_year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['company', 'document_type', 'sequence_year'], 'ppos_company_type_year_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_plan_order_sequences');
    }
};
