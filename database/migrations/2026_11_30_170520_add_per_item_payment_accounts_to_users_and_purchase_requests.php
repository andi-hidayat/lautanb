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
        Schema::table('users_and_purchase_requests', function (Blueprint $table) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('can_use_per_item_payment_accounts')->default(false);
            });

            Schema::table('purchase_requests', function (Blueprint $table): void {
                $table->string('account_payment_mode')->default('single');
            });

            Schema::table('purchase_request_items', function (Blueprint $table): void {
                $table->string('pay_to')->nullable();
                $table->string('bank_merchant_name')->nullable();
                $table->string('account_number')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users_and_purchase_requests', function (Blueprint $table) {
            Schema::table('purchase_request_items', function (Blueprint $table): void {
                $table->dropColumn(['pay_to', 'bank_merchant_name', 'account_number']);
            });

            Schema::table('purchase_requests', function (Blueprint $table): void {
                $table->dropColumn('account_payment_mode');
            });

            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('can_use_per_item_payment_accounts');
            });
        });
    }
};
