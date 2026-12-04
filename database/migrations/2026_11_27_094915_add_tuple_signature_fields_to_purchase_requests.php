<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TUPLE_STAGES = [
        'hr.lba',
        'hr.lbi',
        'legal.lba',
        'legal.lbi',
        'accounting.staff.lba',
        'accounting.staff.lbi',
        'finance.senior_staff.lbi',
        'accounting.supervisor.lbi',
        'marketing.director.lba',
        'finance.staff.lba',
        'operational.staff.lba',
        'operational_fleet.manager.lba',
        'operational_fleet.director.lba',
        'crewing.staff.lba',
        'hr.supervisor.lbi',
        'marketing.staff.lba',
        'procurement.staff.lba',
        'procurement.staff.lbi',
        'marketing.manager.lbi',
        'bod.director.lbi',
        'president_director.lba',
        'president_director.lbi',
    ];

    private const array LEGACY_SIGNATURE_FIELDS = [
        'finance' => 'finance_signature',
        'accounting' => 'accounting_signature',
        'accounting_spv' => 'accounting_spv_signature',
        'director' => 'director_signature',
        'reviewer' => 'reviewer_signature',
        'finance_lba' => 'finance_lba_signature',
        'finance_senior_lba' => 'finance_senior_lba_signature',
        'accounting_tax' => 'accounting_tax_signature',
        'ops_fleet_manager' => 'ops_fleet_manager_signature',
        'director1' => 'director1_signature',
        'director2' => 'director2_signature',
        'director_main' => 'director_main_signature',
    ];

    private const array LEGACY_STATUS_STAGES = [
        'pending_finance' => 'finance',
        'pending_accounting' => 'accounting',
        'pending_accounting_spv' => 'accounting_spv',
        'pending_director' => 'director',
        'pending_reviewer' => 'reviewer',
        'pending_finance_lba' => 'finance_lba',
        'pending_finance_senior_lba' => 'finance_senior_lba',
        'pending_accounting_tax' => 'accounting_tax',
        'pending_ops_fleet_manager' => 'ops_fleet_manager',
        'pending_director_one' => 'director1',
        'pending_director_two' => 'director2',
        'pending_director_main' => 'director_main',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->addSignatureColumns([
            'user_signature',
            ...array_values(self::LEGACY_SIGNATURE_FIELDS),
            ...$this->tupleSignatureFields(),
        ]);

        $this->migrateSettings();
        $this->migrateRequests();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->assertTupleDataCanBeReversed();
        $this->restoreRequests();
        $this->restoreSettings();

        $tupleFields = $this->tupleSignatureFields();

        Schema::table('purchase_requests', function (Blueprint $table) use ($tupleFields): void {
            $table->dropColumn($tupleFields);
        });
    }

    /**
     * Add fields used by the tuple-based workflow while retaining legacy fields for existing records.
     *
     * @param  array<int, string>  $columns
     */
    private function addSignatureColumns(array $columns): void
    {
        $missingColumns = array_values(array_filter(
            $columns,
            static fn (string $column): bool => ! Schema::hasColumn('purchase_requests', $column),
        ));

        if ($missingColumns === []) {
            return;
        }

        Schema::table('purchase_requests', function (Blueprint $table) use ($missingColumns): void {
            foreach ($missingColumns as $column) {
                $table->longText($column)->nullable();
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private function tupleSignatureFields(): array
    {
        return array_map(
            static fn (string $stage): string => str_replace('.', '_', $stage).'_signature',
            self::TUPLE_STAGES,
        );
    }

    private function migrateSettings(): void
    {
        DB::table('purchase_request_document_settings')
            ->select(['id', 'company', 'approval_steps'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $settings): void {
                foreach ($settings as $setting) {
                    $steps = $this->decodeSteps($setting->approval_steps);
                    [$steps, $stageMap] = $this->normalizeSteps($steps, (string) $setting->company);

                    if ($stageMap !== []) {
                        DB::table('purchase_request_document_settings')
                            ->where('id', $setting->id)
                            ->update(['approval_steps' => json_encode($steps, JSON_THROW_ON_ERROR)]);
                    }
                }
            });
    }

    private function migrateRequests(): void
    {
        $columns = [
            'id',
            'company',
            'division',
            'approval_flow',
            'approval_steps',
            'status',
            'rejected_at_stage',
            ...array_values(self::LEGACY_SIGNATURE_FIELDS),
        ];

        DB::table('purchase_requests')
            ->select($columns)
            ->orderBy('id')
            ->chunkById(100, function (Collection $requests): void {
                foreach ($requests as $request) {
                    $company = $request->approval_flow === 'lba' ? 'lba' : (string) $request->company;
                    $steps = $this->decodeSteps($request->approval_steps);
                    [$steps, $stageMap] = $this->normalizeSteps($steps, $company);
                    $updates = [];

                    if ($stageMap !== []) {
                        $updates['approval_steps'] = json_encode($steps, JSON_THROW_ON_ERROR);

                        foreach ($stageMap as $legacyStage => $tupleStage) {
                            $legacyField = self::LEGACY_SIGNATURE_FIELDS[$legacyStage] ?? null;

                            if ($legacyField === null || ! filled($request->{$legacyField} ?? null)) {
                                continue;
                            }

                            $tupleField = str_replace('.', '_', $tupleStage).'_signature';
                            $updates[$tupleField] = $request->{$tupleField} ?? $request->{$legacyField};
                        }

                        $legacyStatusStage = self::LEGACY_STATUS_STAGES[$request->status] ?? null;
                        $tupleStatusStage = $legacyStatusStage === null
                            ? null
                            : ($stageMap[$legacyStatusStage] ?? null);

                        if ($tupleStatusStage !== null) {
                            $updates['status'] = $tupleStatusStage;
                        }

                        if (is_string($request->rejected_at_stage)
                            && isset($stageMap[$request->rejected_at_stage])) {
                            $updates['rejected_at_stage'] = $stageMap[$request->rejected_at_stage];
                        }
                    }

                    if ($updates !== []) {
                        DB::table('purchase_requests')
                            ->where('id', $request->id)
                            ->update($updates);
                    }

                    if ($stageMap !== [] && Schema::hasTable('purchase_request_approval_histories')) {
                        $histories = DB::table('purchase_request_approval_histories')
                            ->where('purchase_request_id', $request->id)
                            ->get(['id', 'stage']);

                        foreach ($histories as $history) {
                            if (isset($stageMap[$history->stage])) {
                                DB::table('purchase_request_approval_histories')
                                    ->where('id', $history->id)
                                    ->update(['stage' => $stageMap[$history->stage]]);
                            }
                        }
                    }
                }
            });
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, string>}
     */
    private function normalizeSteps(array $steps, string $company): array
    {
        $stageMap = [];

        foreach ($steps as &$step) {
            if (! is_array($step) || ! is_string($step['stage'] ?? null)) {
                continue;
            }

            $legacyStage = $step['stage'];
            $tuple = $this->employeeTupleForStep($step, $company);

            if ($tuple === null) {
                continue;
            }

            if ($legacyStage === $tuple) {
                continue;
            }

            $step['legacy_stage'] ??= $legacyStage;
            $step['stage'] = $tuple;
            $stageMap[$legacyStage] = $tuple;
        }
        unset($step);

        return [$steps, $stageMap];
    }

    /**
     * @param  array<string, mixed>  $step
     */
    private function employeeTupleForStep(array &$step, string $fallbackCompany): ?string
    {
        if (($step['approver_type'] ?? null) === 'requester') {
            return null;
        }

        $division = is_string($step['division'] ?? null) ? $step['division'] : null;
        $position = is_string($step['position'] ?? null) ? $step['position'] : null;
        $company = is_string($step['company'] ?? null) && $step['company'] !== ''
            ? $step['company']
            : $fallbackCompany;

        if (($step['approver_type'] ?? null) === 'name' && $division === null && $position === null) {
            $employee = DB::table('employees')
                ->where('name', 'like', (string) ($step['signer_name'] ?? '').'%')
                ->orderBy('id')
                ->first(['division', 'position', 'company']);

            if ($employee !== null) {
                $division = $employee->division;
                $position = $employee->position;
                $company = $employee->company;
                $step['division'] = $division;
                $step['position'] = $position;
                $step['company'] = $company;
            }
        }

        if (in_array($step['approver_type'] ?? null, ['position', 'division'], true)
            && blank($step['company'] ?? null)) {
            $step['company'] = $company;
        }

        $tuple = implode('.', array_values(array_filter(
            [$division, $position, $company],
            static fn (?string $value): bool => $value !== null && $value !== '',
        )));

        return in_array($tuple, self::TUPLE_STAGES, true) ? $tuple : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeSteps(mixed $approvalSteps): array
    {
        if (is_array($approvalSteps)) {
            return $approvalSteps;
        }

        if (! is_string($approvalSteps) || $approvalSteps === '') {
            return [];
        }

        $steps = json_decode($approvalSteps, true);

        return is_array($steps) ? $steps : [];
    }

    private function assertTupleDataCanBeReversed(): void
    {
        foreach (['purchase_requests', 'purchase_request_document_settings'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->select(['id', 'approval_steps'])->get();

            foreach ($rows as $row) {
                foreach ($this->decodeSteps($row->approval_steps) as $step) {
                    if (
                        is_array($step)
                        && in_array($step['stage'] ?? null, self::TUPLE_STAGES, true)
                        && ! filled($step['legacy_stage'] ?? null)
                    ) {
                        throw new RuntimeException(
                            'Tuple workflow data created after migration cannot be rolled back without losing signature history.',
                        );
                    }
                }
            }
        }
    }

    private function restoreRequests(): void
    {
        DB::table('purchase_requests')
            ->select(['id', 'approval_steps', 'status', 'rejected_at_stage', ...$this->tupleSignatureFields()])
            ->orderBy('id')
            ->chunkById(100, function (Collection $requests): void {
                foreach ($requests as $request) {
                    $steps = $this->decodeSteps($request->approval_steps);
                    $stageMap = [];
                    $updates = [];

                    foreach ($steps as &$step) {
                        if (! is_array($step) || ! filled($step['legacy_stage'] ?? null)) {
                            continue;
                        }

                        $tupleStage = (string) $step['stage'];
                        $legacyStage = (string) $step['legacy_stage'];
                        $stageMap[$tupleStage] = $legacyStage;
                        $step['stage'] = $legacyStage;
                        unset($step['legacy_stage']);

                        $legacyField = self::LEGACY_SIGNATURE_FIELDS[$legacyStage] ?? null;
                        $tupleField = str_replace('.', '_', $tupleStage).'_signature';

                        if ($legacyField !== null && filled($request->{$tupleField} ?? null)) {
                            $updates[$legacyField] = $request->{$tupleField};
                        }
                    }
                    unset($step);

                    if ($stageMap !== []) {
                        $updates['approval_steps'] = json_encode($steps, JSON_THROW_ON_ERROR);
                        $newStatusStage = $request->status;

                        if (isset($stageMap[$newStatusStage])) {
                            $updates['status'] = $this->legacyStatusForStage($stageMap[$newStatusStage]);
                        }

                        if (is_string($request->rejected_at_stage)
                            && isset($stageMap[$request->rejected_at_stage])) {
                            $updates['rejected_at_stage'] = $stageMap[$request->rejected_at_stage];
                        }

                        DB::table('purchase_requests')->where('id', $request->id)->update($updates);

                        if (Schema::hasTable('purchase_request_approval_histories')) {
                            $histories = DB::table('purchase_request_approval_histories')
                                ->where('purchase_request_id', $request->id)
                                ->get(['id', 'stage']);

                            foreach ($histories as $history) {
                                if (isset($stageMap[$history->stage])) {
                                    DB::table('purchase_request_approval_histories')
                                        ->where('id', $history->id)
                                        ->update(['stage' => $stageMap[$history->stage]]);
                                }
                            }
                        }
                    }
                }
            });
    }

    private function restoreSettings(): void
    {
        DB::table('purchase_request_document_settings')
            ->select(['id', 'approval_steps'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $settings): void {
                foreach ($settings as $setting) {
                    $steps = $this->decodeSteps($setting->approval_steps);
                    $changed = false;

                    foreach ($steps as &$step) {
                        if (! is_array($step) || ! filled($step['legacy_stage'] ?? null)) {
                            continue;
                        }

                        $step['stage'] = $step['legacy_stage'];
                        unset($step['legacy_stage']);
                        $changed = true;
                    }
                    unset($step);

                    if ($changed) {
                        DB::table('purchase_request_document_settings')
                            ->where('id', $setting->id)
                            ->update(['approval_steps' => json_encode($steps, JSON_THROW_ON_ERROR)]);
                    }
                }
            });
    }

    private function legacyStatusForStage(string $stage): ?string
    {
        return array_search($stage, self::LEGACY_STATUS_STAGES, true) ?: null;
    }
};
