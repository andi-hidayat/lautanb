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
        Schema::table('ship_certificates', function (Blueprint $table) {
            if (! Schema::hasColumn('ship_certificates', 'attachments')) {
                $table->json('attachments')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ship_certificates', function (Blueprint $table) {
            if (Schema::hasColumn('ship_certificates', 'attachments')) {
                $table->dropColumn('attachments');
            }
        });
    }
};
