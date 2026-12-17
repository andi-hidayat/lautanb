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
        Schema::create('purchase_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('purchase_item_name');
            $table->string('year');
            $table->text('description')->nullable();
            $table->text('purpose')->nullable();
            $table->string('company')->default('lbi')->index();
            $table->string('document_type')->default('purchase_order');
            $table->string('order_number')->nullable();
            $table->dateTime('order_date')->nullable();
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
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->decimal('pph_amount', 15, 2)->nullable();
            $table->string('approval_status')->default('pending');
            $table->longText('president_director_signature')->nullable();
            $table->foreignId('president_director_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('president_director_signed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_plan_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->integer('quantity')->nullable();
            $table->decimal('total_cost', 15, 2)->nullable();
            $table->timestamps();
            $table->string('supplier_name')->nullable();
            $table->longText('spesification')->nullable();
            $table->string('attachment')->nullable();
            $table->string('unit')->nullable();
            $table->string('pdf_attachment')->nullable();
            $table->json('image_attachments')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_plan_items');
        Schema::dropIfExists('purchase_plans');
    }
};
