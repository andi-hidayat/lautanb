<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->enum('division', [
                'finance',
                'accounting',
                'hr',
                'ga',
                'it',
                'legal',
                'marketing',
                'sales',
                'secretary',
                'personal_assistant',
                'logistic',
                'hse',
                'operational',
                'operational_fleet',
                'crewing',
                'procurement',
                'technical',
                'auditor',
                'bod',
            ])->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('employees')
            ->where('division', 'operational_fleet')
            ->update(['division' => 'operational']);

        Schema::table('employees', function (Blueprint $table) {
            $table->enum('division', [
                'finance',
                'accounting',
                'hr',
                'ga',
                'it',
                'legal',
                'marketing',
                'sales',
                'secretary',
                'personal_assistant',
                'logistic',
                'hse',
                'operational',
                'crewing',
                'procurement',
                'technical',
                'auditor',
                'bod',
            ])->nullable()->change();
        });
    }
};
