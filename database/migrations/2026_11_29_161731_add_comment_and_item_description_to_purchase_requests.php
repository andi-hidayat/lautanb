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
        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->text('comment')->nullable();
        });

        Schema::table('purchase_request_items', function (Blueprint $table): void {
            $table->text('description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table): void {
            $table->dropColumn('description');
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropColumn('comment');
        });
    }
};
