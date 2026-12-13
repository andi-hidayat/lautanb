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
        if (Schema::hasTable('fw_consumers')) {
            if (! Schema::hasTable('fresh_water_consumers')) {
                Schema::rename('fw_consumers', 'fresh_water_consumers');
            }

            return;
        }

        if (! Schema::hasTable('fresh_water_consumers')) {
            Schema::create('fresh_water_consumers', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fresh_water_consumers') && ! Schema::hasTable('fw_consumers')) {
            Schema::rename('fresh_water_consumers', 'fw_consumers');
        }
    }
};
