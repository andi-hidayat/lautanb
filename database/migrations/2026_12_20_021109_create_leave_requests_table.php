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
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('name');
            $table->enum('leave_type', [
                'annual_leave',
                'unpaid_leave',
                'sick_leave',
                'marriage_leave',
                'child_marriage_leave',
                'child_circumcision_leave',
                'maternity_leave',
                'miscarriage_leave',
                'paternity_leave',
                'paternity_miscarriage_leave',
                'bereavement_spouse',
                'bereavement_immediate',
                'bereavement_household',
                'hajj_pilgrimage',
                'late_arrival',
                'early_departure',
            ]);
            $table->integer('duration_days');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            $table->string('line_manager_name');
            $table->string('medical_certificate')->nullable();
            $table->string('supporting_document')->nullable();
            $table->enum('hr_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('manager_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('director_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('final_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
