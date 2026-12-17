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
        Schema::create('product_comparisons', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->json('products')->nullable();
            $table->foreignId('purchase_plan_item_id')->nullable()->constrained()->nullOnDelete();
            $table->text('selection_rationale')->nullable();
            $table->string('company')->default('lbi')->index();
            $table->timestamps();
        });

        Schema::table('purchase_request_items', function (Blueprint $table): void {
            $table->foreignId('product_comparison_id')->nullable()->constrained()->nullOnDelete();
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
        });

        Schema::dropIfExists('product_comparisons');
    }
};
