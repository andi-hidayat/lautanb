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
        $tableName = 'inspection_report_document_settings';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('company', 3);
                $table->string('division');
                $table->string('position');
                $table->string('number_prefix', 64);
                $table->unsignedInteger('next_number')->default(1);
                $table->unsignedSmallInteger('sequence_year')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasIndex($tableName, ['number_prefix'], 'unique')) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unique('number_prefix', 'ir_doc_set_prefix_uq');
            });
        }

        if (! Schema::hasIndex($tableName, ['company', 'division', 'position'], 'unique')) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unique(['company', 'division', 'position'], 'ir_doc_set_identity_uq');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_report_document_settings');
    }
};
