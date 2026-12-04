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
        Schema::table('purchase_plans', function (Blueprint $table) {
            $table->string('document_type')->default('purchase_order');
            $table->string('order_number')->nullable();
            $table->date('order_date')->nullable();
            $table->string('recipient_name')->nullable();
            $table->text('recipient_address')->nullable();
            $table->string('recipient_phone')->nullable();
            $table->string('attention')->nullable();
            $table->string('requisition_number')->nullable();
            $table->string('quotation_number')->nullable();
            $table->string('delivery_terms')->nullable();
            $table->string('payment_terms')->nullable();
            $table->text('special_comments')->nullable();
            $table->decimal('tax_percentage', 5, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_plans', function (Blueprint $table) {
            $table->dropColumn([
                'document_type',
                'order_number',
                'order_date',
                'recipient_name',
                'recipient_address',
                'recipient_phone',
                'attention',
                'requisition_number',
                'quotation_number',
                'delivery_terms',
                'payment_terms',
                'special_comments',
                'tax_percentage',
            ]);
        });
    }
};
