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
        Schema::create('purchase_request_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();
            $table->date('paid_at');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 64);
            $table->string('proof_path');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_request_payments');
    }
};
