<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fresh_water_reports', function (Blueprint $table) {
            $table->dateTime('issue_date')->nullable()->after('date');
        });

        DB::table('fresh_water_reports')
            ->select(['id', 'date'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $reports): void {
                foreach ($reports as $report) {
                    DB::table('fresh_water_reports')
                        ->where('id', $report->id)
                        ->update(['issue_date' => $report->date.' 00:00:00']);
                }
            });

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->dropUnique('fresh_water_reports_date_unique');
            $table->dropColumn('date');
            $table->dateTime('issue_date')->nullable(false)->change();
        });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->date('usage_start_date')->nullable();
            $table->date('usage_end_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $duplicateIssueDates = DB::table('fresh_water_reports')
            ->selectRaw('DATE(issue_date) as issue_day')
            ->groupByRaw('DATE(issue_date)')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateIssueDates) {
            throw new RuntimeException('Cannot restore unique report dates while multiple reports share a date.');
        }

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->date('date')->nullable()->after('id');
        });

        DB::table('fresh_water_reports')
            ->select(['id', 'issue_date'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $reports): void {
                foreach ($reports as $report) {
                    DB::table('fresh_water_reports')
                        ->where('id', $report->id)
                        ->update(['date' => substr($report->issue_date, 0, 10)]);
                }
            });

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->date('date')->nullable(false)->change();
            $table->unique('date', 'fresh_water_reports_date_unique');
            $table->dropColumn('issue_date');
        });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->dropColumn(['usage_start_date', 'usage_end_date']);
        });
    }
};
