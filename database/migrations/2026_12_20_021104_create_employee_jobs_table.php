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
        Schema::create('employee_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('department');
            $table->string('division')->nullable();
            $table->string('position');
            $table->string('grade')->nullable();
            $table->string('employment_status');
            $table->date('join_date');
            $table->date('contract_start')->nullable();
            $table->date('contract_end')->nullable();
            $table->string('supervisor')->nullable();
            $table->string('work_location');
            $table->string('shift')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_jobs');
    }
};
