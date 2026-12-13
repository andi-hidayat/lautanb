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
            $table->decimal('rob_awal', 10, 2)->default(0);
            $table->decimal('fw_in', 10, 2)->default(0);
        });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->string('consumer_name')->nullable();
            $table->foreignId('fw_consumer_id')->nullable()->change();
        });

        DB::table('fresh_water_reports')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function (Collection $reports): void {
                foreach ($reports as $report) {
                    $days = DB::table('fresh_water_report_days')
                        ->where('fresh_water_report_id', $report->id)
                        ->orderBy('date')
                        ->get(['rob_awal', 'fw_in']);

                    if ($days->isEmpty()) {
                        continue;
                    }

                    DB::table('fresh_water_reports')
                        ->where('id', $report->id)
                        ->update([
                            'rob_awal' => $days->first()->rob_awal,
                            'fw_in' => $days->sum('fw_in'),
                        ]);
                }
            });

        DB::table('fresh_water_report_items')
            ->select(['id', 'fw_consumer_id'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $items): void {
                foreach ($items as $item) {
                    $name = DB::table('fresh_water_consumers')
                        ->where('id', $item->fw_consumer_id)
                        ->value('name');

                    if ($name === null) {
                        throw new RuntimeException("Fresh water consumer {$item->fw_consumer_id} was not found.");
                    }

                    DB::table('fresh_water_report_items')
                        ->where('id', $item->id)
                        ->update(['consumer_name' => $name]);
                }
            });

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->string('consumer_name')->nullable(false)->change();
            $table->unique(
                ['fresh_water_report_day_id', 'consumer_name'],
                'fresh_water_report_day_name_unique',
            );
        });

        Schema::table('fresh_water_report_days', function (Blueprint $table): void {
            $table->dropColumn(['rob_awal', 'fw_in', 'rob_akhir']);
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
            throw new RuntimeException('Cannot restore daily ROB values while reports contain multiple daily entries.');
        }

        DB::table('fresh_water_report_items')
            ->select(['id', 'consumer_name'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $items): void {
                foreach ($items as $item) {
                    DB::table('fresh_water_consumers')->insertOrIgnore([
                        'name' => $item->consumer_name,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $consumerId = DB::table('fresh_water_consumers')
                        ->where('name', $item->consumer_name)
                        ->value('id');

                    if ($consumerId === null) {
                        throw new RuntimeException("Fresh water consumer '{$item->consumer_name}' could not be restored.");
                    }

                    DB::table('fresh_water_report_items')
                        ->where('id', $item->id)
                        ->update(['fw_consumer_id' => $consumerId]);
                }
            });

        Schema::table('fresh_water_report_days', function (Blueprint $table): void {
            $table->decimal('rob_awal', 10, 2)->default(0);
            $table->decimal('fw_in', 10, 2)->default(0);
            $table->decimal('rob_akhir', 10, 2)->default(0);
        });

        DB::table('fresh_water_report_days')
            ->join('fresh_water_reports', 'fresh_water_reports.id', '=', 'fresh_water_report_days.fresh_water_report_id')
            ->update([
                'fresh_water_report_days.rob_awal' => DB::raw('fresh_water_reports.rob_awal'),
                'fresh_water_report_days.fw_in' => DB::raw('fresh_water_reports.fw_in'),
                'fresh_water_report_days.rob_akhir' => DB::raw(
                    'fresh_water_reports.rob_awal + fresh_water_reports.fw_in - fresh_water_report_days.total_usage',
                ),
            ]);

        Schema::table('fresh_water_report_items', function (Blueprint $table): void {
            $table->dropUnique('fresh_water_report_day_name_unique');
            $table->dropColumn('consumer_name');
            $table->foreignId('fw_consumer_id')->nullable(false)->change();
        });

        Schema::table('fresh_water_reports', function (Blueprint $table): void {
            $table->dropColumn(['rob_awal', 'fw_in']);
        });
    }
};
