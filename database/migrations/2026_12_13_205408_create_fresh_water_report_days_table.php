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
        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->date('period_start_date')->nullable()->after('issue_date');
            $table->date('period_end_date')->nullable()->after('period_start_date');
        });

        Schema::create('fresh_water_report_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fresh_water_report_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('rob_awal', 10, 2)->default(0);
            $table->decimal('fw_in', 10, 2)->default(0);
            $table->decimal('total_usage', 10, 2)->default(0);
            $table->decimal('rob_akhir', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['fresh_water_report_id', 'date'], 'fresh_water_report_day_date_unique');
        });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->foreignId('fresh_water_report_day_id')->nullable()->after('fresh_water_report_id');
        });

        DB::table('fresh_water_reports')
            ->select(['id', 'issue_date', 'rob_awal', 'fw_in', 'total_usage', 'rob_akhir'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $reports): void {
                foreach ($reports as $report) {
                    $date = substr((string) $report->issue_date, 0, 10);
                    $dayId = DB::table('fresh_water_report_days')->insertGetId([
                        'fresh_water_report_id' => $report->id,
                        'date' => $date,
                        'rob_awal' => $report->rob_awal,
                        'fw_in' => $report->fw_in,
                        'total_usage' => $report->total_usage,
                        'rob_akhir' => $report->rob_akhir,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('fresh_water_reports')
                        ->where('id', $report->id)
                        ->update([
                            'period_start_date' => $date,
                            'period_end_date' => $date,
                        ]);

                    DB::table('fresh_water_report_items')
                        ->where('fresh_water_report_id', $report->id)
                        ->update(['fresh_water_report_day_id' => $dayId]);
                }
            });

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->date('period_start_date')->nullable(false)->change();
            $table->date('period_end_date')->nullable(false)->change();
            $table->dropColumn(['rob_awal', 'fw_in', 'total_usage', 'rob_akhir']);
        });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->dropForeign('fresh_water_report_items_fresh_water_report_id_foreign');
            $table->dropUnique('fresh_water_report_consumer_unique');
            $table->dropColumn([
                'fresh_water_report_id',
                'usage_start_date',
                'usage_end_date',
            ]);
            $table->foreignId('fresh_water_report_day_id')->nullable(false)->change();
            $table->foreign('fresh_water_report_day_id')
                ->references('id')
                ->on('fresh_water_report_days')
                ->cascadeOnDelete();
            $table->unique(
                ['fresh_water_report_day_id', 'fw_consumer_id'],
                'fresh_water_report_day_consumer_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $reportsWithMultipleDays = DB::table('fresh_water_report_days')
            ->select('fresh_water_report_id')
            ->groupBy('fresh_water_report_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($reportsWithMultipleDays) {
            throw new RuntimeException('Cannot roll back reports that contain multiple daily entries.');
        }

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->decimal('rob_awal', 10, 2)->default(0)->after('period_end_date');
            $table->decimal('fw_in', 10, 2)->default(0);
            $table->decimal('total_usage', 10, 2)->default(0);
            $table->decimal('rob_akhir', 10, 2)->default(0);
        });

        DB::table('fresh_water_report_days')
            ->select(['id', 'fresh_water_report_id', 'rob_awal', 'fw_in', 'total_usage', 'rob_akhir'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $days): void {
                foreach ($days as $day) {
                    DB::table('fresh_water_reports')
                        ->where('id', $day->fresh_water_report_id)
                        ->update([
                            'rob_awal' => $day->rob_awal,
                            'fw_in' => $day->fw_in,
                            'total_usage' => $day->total_usage,
                            'rob_akhir' => $day->rob_akhir,
                        ]);
                }
            });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->foreignId('fresh_water_report_id')->nullable()->after('id');
        });

        DB::table('fresh_water_report_items')
            ->select(['id', 'fresh_water_report_day_id'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $items): void {
                foreach ($items as $item) {
                    $reportId = DB::table('fresh_water_report_days')
                        ->where('id', $item->fresh_water_report_day_id)
                        ->value('fresh_water_report_id');

                    DB::table('fresh_water_report_items')
                        ->where('id', $item->id)
                        ->update(['fresh_water_report_id' => $reportId]);
                }
            });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->dropForeign('fresh_water_report_items_fresh_water_report_day_id_foreign');
            $table->dropUnique('fresh_water_report_day_consumer_unique');
            $table->dropColumn('fresh_water_report_day_id');
            $table->foreignId('fresh_water_report_id')->nullable(false)->change();
            $table->foreign('fresh_water_report_id')
                ->references('id')
                ->on('fresh_water_reports')
                ->cascadeOnDelete();
            $table->unique(
                ['fresh_water_report_id', 'fw_consumer_id'],
                'fresh_water_report_consumer_unique',
            );
            $table->date('usage_start_date')->nullable();
            $table->date('usage_end_date')->nullable();
        });

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->dropColumn(['period_start_date', 'period_end_date']);
        });

        Schema::dropIfExists('fresh_water_report_days');
    }
};
