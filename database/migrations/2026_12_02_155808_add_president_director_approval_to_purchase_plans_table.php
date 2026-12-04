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
        Schema::table('purchase_plans', function (Blueprint $table): void {
            $table->string('approval_status')->default('pending');
            $table->longText('president_director_signature')->nullable();
            $table->foreignId('president_director_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('president_director_signed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_plans', function (Blueprint $table): void {
            $table->dropForeign(['president_director_signed_by']);
            $table->dropForeign(['rejected_by']);
            $table->dropColumn([
                'approval_status',
                'president_director_signature',
                'president_director_signed_by',
                'president_director_signed_at',
                'rejection_reason',
                'rejected_by',
                'rejected_at',
            ]);
        });
    }
};
