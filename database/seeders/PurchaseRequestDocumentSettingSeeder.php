<?php

namespace Database\Seeders;

use App\Models\PurchaseRequestDocumentSetting;
use Illuminate\Database\Seeder;

class PurchaseRequestDocumentSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['lbi', 'lba'] as $company) {
            foreach (array_keys(PurchaseRequestDocumentSetting::DIVISIONS) as $division) {
                if (PurchaseRequestDocumentSetting::defaultApprovalStepsFor($company, $division) === []) {
                    continue;
                }

                PurchaseRequestDocumentSetting::query()->firstOrCreate(
                    [
                        'company' => $company,
                        'division' => $division,
                    ],
                    [
                        'document_number' => 'FRM-'.strtoupper($division),
                        'revision_number' => '02',
                        'effective_date' => today()->startOfYear()->toDateString(),
                        'number_prefix' => ($company === 'lba' ? 'PR/LBA/' : 'PR/').strtoupper($division),
                    ],
                );
            }
        }
    }
}
