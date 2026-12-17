<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\InspectionReportDocumentSetting;
use App\Models\PurchaseRequestDocumentSetting;
use Illuminate\Database\Seeder;

class InspectionReportDocumentSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $employees = Employee::query()
            ->whereIn('company', ['lbi', 'lba'])
            ->whereNotNull('division')
            ->whereNotNull('position')
            ->get(['company', 'division', 'position'])
            ->unique(fn (Employee $employee): string => implode('|', [
                $employee->company,
                $employee->division,
                $employee->position,
            ]));

        foreach ($employees as $employee) {
            if (! array_key_exists($employee->division, PurchaseRequestDocumentSetting::DIVISIONS)) {
                continue;
            }

            $prefix = implode('/', [
                'INS',
                strtoupper($employee->company),
                PurchaseRequestDocumentSetting::divisionCodeFor($employee->division),
                strtoupper($employee->position),
            ]);

            InspectionReportDocumentSetting::query()->firstOrCreate(
                [
                    'company' => $employee->company,
                    'division' => $employee->division,
                    'position' => $employee->position,
                ],
                [
                    'number_prefix' => $prefix,
                ],
            );
        }
    }
}
