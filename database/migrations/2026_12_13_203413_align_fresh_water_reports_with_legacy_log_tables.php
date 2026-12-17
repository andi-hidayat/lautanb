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
        if (Schema::hasTable('fresh_water_reports') && ! Schema::hasColumn('fresh_water_reports', 'date')) {
            if (Schema::hasTable('legacy_fresh_water_consumers')) {
                throw new RuntimeException('The legacy Fresh Water consumer archive already exists.');
            }

            Schema::rename('fresh_water_reports', 'legacy_fresh_water_consumers');
        }

        if (! Schema::hasTable('fresh_water_consumers')) {
            Schema::create('fresh_water_consumers', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (
            Schema::hasTable('legacy_fresh_water_consumers')
            && Schema::hasColumn('legacy_fresh_water_consumers', 'name')
            && Schema::hasColumn('legacy_fresh_water_consumers', 'is_active')
        ) {
            $legacyConsumers = DB::table('legacy_fresh_water_consumers')
                ->select('name', 'is_active', 'created_at', 'updated_at')
                ->get();

            foreach ($legacyConsumers as $legacyConsumer) {
                DB::table('fresh_water_consumers')->insertOrIgnore([
                    'name' => $legacyConsumer->name,
                    'is_active' => $legacyConsumer->is_active,
                    'created_at' => $legacyConsumer->created_at,
                    'updated_at' => $legacyConsumer->updated_at,
                ]);
            }
        }

        if (! Schema::hasTable('fresh_water_reports') && Schema::hasTable('fresh_water_logs')) {
            Schema::rename('fresh_water_logs', 'fresh_water_reports');
        }

        if (! Schema::hasTable('fresh_water_reports')) {
            Schema::create('fresh_water_reports', function (Blueprint $table): void {
                $table->id();
                $table->date('date')->unique();
                $table->decimal('rob_awal', 10, 2)->default(0);
                $table->decimal('fw_in', 10, 2)->default(0);
                $table->decimal('total_usage', 10, 2)->default(0);
                $table->decimal('rob_akhir', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('fresh_water_log_items') && ! Schema::hasTable('fresh_water_report_items')) {
            Schema::rename('fresh_water_log_items', 'fresh_water_report_items');

            if (Schema::hasColumn('fresh_water_report_items', 'fresh_water_log_id')) {
                Schema::table('fresh_water_report_items', function (Blueprint $table): void {
                    $table->renameColumn('fresh_water_log_id', 'fresh_water_report_id');
                });
            }
        }

        if (! Schema::hasTable('fresh_water_report_items')) {
            Schema::create('fresh_water_report_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fresh_water_report_id')->constrained()->cascadeOnDelete();
                $table->foreignId('fw_consumer_id')->constrained('fresh_water_consumers')->cascadeOnDelete();
                $table->decimal('amount', 10, 2)->default(0);
                $table->timestamps();
                $table->unique(['fresh_water_report_id', 'fw_consumer_id'], 'fresh_water_report_consumer_unique');
            });
        }

        $this->migrateIssueDateColumns();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->restoreLegacyIssueDateColumns();

        if (Schema::hasTable('fresh_water_report_items') && ! Schema::hasTable('fresh_water_log_items')) {
            if (Schema::hasColumn('fresh_water_report_items', 'fresh_water_report_id')) {
                Schema::table('fresh_water_report_items', function (Blueprint $table): void {
                    $table->renameColumn('fresh_water_report_id', 'fresh_water_log_id');
                });
            }

            Schema::rename('fresh_water_report_items', 'fresh_water_log_items');
        }

        if (Schema::hasTable('fresh_water_reports') && ! Schema::hasTable('fresh_water_logs')) {
            Schema::rename('fresh_water_reports', 'fresh_water_logs');
        }

        if (Schema::hasTable('legacy_fresh_water_consumers') && ! Schema::hasTable('fresh_water_reports')) {
            Schema::rename('legacy_fresh_water_consumers', 'fresh_water_reports');
        }
    }

    private function migrateIssueDateColumns(): void
    {
        if (
            Schema::hasTable('fresh_water_reports')
            && Schema::hasColumn('fresh_water_reports', 'date')
            && ! Schema::hasColumn('fresh_water_reports', 'issue_date')
        ) {
            Schema::table('fresh_water_reports', function (Blueprint $table): void {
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

            if (Schema::hasIndex('fresh_water_reports', ['date'], 'unique')) {
                Schema::table('fresh_water_reports', function (Blueprint $table): void {
                    $table->dropUnique('fresh_water_reports_date_unique');
                });
            }

            Schema::table('fresh_water_reports', function (Blueprint $table): void {
                $table->dropColumn('date');
                $table->dateTime('issue_date')->nullable(false)->change();
            });
        }

        if (Schema::hasTable('fresh_water_report_items')) {
            foreach (['usage_start_date', 'usage_end_date'] as $column) {
                if (Schema::hasColumn('fresh_water_report_items', $column)) {
                    continue;
                }

                Schema::table('fresh_water_report_items', function (Blueprint $table) use ($column): void {
                    $table->date($column)->nullable();
                });
            }
        }
    }

    private function restoreLegacyIssueDateColumns(): void
    {
        if (
            Schema::hasTable('fresh_water_reports')
            && Schema::hasColumn('fresh_water_reports', 'issue_date')
            && ! Schema::hasColumn('fresh_water_reports', 'date')
        ) {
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
                            ->update(['date' => substr((string) $report->issue_date, 0, 10)]);
                    }
                });

            Schema::table('fresh_water_reports', function (Blueprint $table): void {
                $table->date('date')->nullable(false)->change();
                $table->unique('date', 'fresh_water_reports_date_unique');
                $table->dropColumn('issue_date');
            });
        }

        if (Schema::hasTable('fresh_water_report_items')) {
            $usageDateColumns = array_values(array_filter(
                ['usage_start_date', 'usage_end_date'],
                static fn (string $column): bool => Schema::hasColumn('fresh_water_report_items', $column),
            ));

            if ($usageDateColumns !== []) {
                Schema::table('fresh_water_report_items', function (Blueprint $table) use ($usageDateColumns): void {
                    $table->dropColumn($usageDateColumns);
                });
            }
        }
    }
};
