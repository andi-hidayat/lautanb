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
        Schema::table('employees', function (Blueprint $table) {
            $table->string('nik')->nullable()->unique()->after('email');
            $table->string('birth_place')->nullable()->after('nik');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('gender')->nullable()->after('birth_date');
            $table->string('religion')->nullable()->after('gender');
            $table->string('marital_status')->nullable()->after('religion');
            $table->string('phone')->nullable()->after('marital_status');
            $table->text('address')->nullable()->after('phone');
            $table->string('photo')->nullable()->after('address');
            $table->string('employment_status')->nullable()->after('photo');
            $table->string('employment_type')->nullable()->after('employment_status');
            $table->unsignedBigInteger('office_location_id')->nullable()->after('company');
            $table->decimal('basic_salary', 15, 2)->default(0)->after('office_location_id');
            $table->decimal('fixed_allowance', 15, 2)->default(0)->after('basic_salary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'nik',
                'birth_place',
                'birth_date',
                'gender',
                'religion',
                'marital_status',
                'phone',
                'address',
                'photo',
                'employment_status',
                'employment_type',
                'office_location_id',
                'basic_salary',
                'fixed_allowance',
            ]);
        });
    }
};
