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
        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->string('unit')->nullable();
        });

        Schema::table('product_comparisons', function (Blueprint $table): void {
            $table->foreignId('purchase_plan_item_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->text('selection_rationale')->nullable();
        });

        Schema::table('purchase_request_items', function (Blueprint $table): void {
            $table->foreignId('product_comparison_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->string('unit')->nullable();
            $table->decimal('shipping_cost', 15, 2)->nullable();
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->unique(
                ['purchase_request_id', 'product_comparison_id'],
                'purchase_request_items_request_comparison_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table): void {
            $table->dropUnique('purchase_request_items_request_comparison_unique');
            $table->dropConstrainedForeignId('product_comparison_id');
            $table->dropColumn(['supplier_name', 'unit', 'shipping_cost', 'tax_amount']);
        });

        Schema::table('product_comparisons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('purchase_plan_item_id');
            $table->dropColumn('selection_rationale');
        });

        Schema::table('purchase_plan_items', function (Blueprint $table): void {
            $table->dropColumn('unit');
        });
    }
};
