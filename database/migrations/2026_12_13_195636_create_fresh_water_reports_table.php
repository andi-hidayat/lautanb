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
        Schema::create('fresh_water_reports', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('rob_awal', 10, 2)->default(0);
            $table->decimal('fw_in', 10, 2)->default(0);
            $table->decimal('total_usage', 10, 2)->default(0);
            $table->decimal('rob_akhir', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('fw_consumers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('fresh_water_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fresh_water_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fw_consumer_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['fresh_water_report_id', 'fw_consumer_id'], 'fresh_water_report_consumer_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fresh_water_report_items');
        Schema::dropIfExists('fresh_water_reports');
        Schema::dropIfExists('fw_consumers');
    }
};
