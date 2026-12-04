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
        Schema::table('purchase_plans', function (Blueprint $table): void {
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->decimal('pph_amount', 15, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_plans', function (Blueprint $table): void {
            $table->dropColumn(['tax_amount', 'pph_amount']);
        });
    }
};
