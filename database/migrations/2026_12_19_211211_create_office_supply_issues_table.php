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
        Schema::create('office_supply_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_supply_id')->constrained()->restrictOnDelete();
            $table->foreignId('office_supply_request_id')
                ->nullable()
                ->unique()
                ->constrained()
                ->nullOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->text('reason');
            $table->string('user_name')->nullable();
            $table->string('location');
            $table->string('company')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('office_supply_issues');
    }
};
