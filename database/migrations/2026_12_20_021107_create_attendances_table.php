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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('name');
            $table->string('email');
            $table->time('check_in')->nullable();
            $table->enum('check_in_location_type', ['kantor', 'lapangan'])->nullable();
            $table->string('check_in_coordinate')->nullable();
            $table->time('check_out')->nullable();
            $table->enum('check_out_location_type', ['kantor', 'lapangan'])->nullable();
            $table->string('check_out_coordinate')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
