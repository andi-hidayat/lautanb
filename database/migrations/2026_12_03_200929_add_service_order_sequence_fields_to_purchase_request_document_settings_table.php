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
        Schema::table('purchase_request_document_settings', function (Blueprint $table) {
            $table->unsignedInteger('service_order_next_number')->default(1);
            $table->unsignedSmallInteger('service_order_sequence_year')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_request_document_settings', function (Blueprint $table) {
            $table->dropColumn(['service_order_next_number', 'service_order_sequence_year']);
        });
    }
};
