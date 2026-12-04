<?php

use App\Services\Approval\ApprovalRouteRegistry;
use App\Services\Approval\ApprovalStepNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array LEGACY_SIGNER_NAMES_LBA = [
        'Dhya',
        'Selvi Rahmawati',
        'Tubagus Sururi',
        'Denny',
        'Firmannudin',
        'Sayid Segap',
        'Kabal Yudhanegara',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $settings = DB::table('purchase_request_document_settings')
            ->get(['id', 'company', 'division', 'approval_steps']);

        foreach ($settings as $setting) {
            $company = (string) $setting->company;
            $division = (string) $setting->division;
            $steps = is_string($setting->approval_steps)
                ? json_decode($setting->approval_steps, true)
                : $setting->approval_steps;

            if (! is_array($steps) || $steps === [] || $this->isLegacyDefault($steps, $company)) {
                $newSteps = ApprovalRouteRegistry::defaultStepsFor($company, $division);

                if ($newSteps !== []) {
                    DB::table('purchase_request_document_settings')
                        ->where('id', $setting->id)
                        ->update(['approval_steps' => json_encode($newSteps, JSON_THROW_ON_ERROR)]);
                }
            } else {
                $normalized = ApprovalStepNormalizer::normalize($steps, $company);

                if ($normalized !== $steps) {
                    DB::table('purchase_request_document_settings')
                        ->where('id', $setting->id)
                        ->update(['approval_steps' => json_encode($normalized, JSON_THROW_ON_ERROR)]);
                }
            }
        }

        DB::table('purchase_requests')
            ->select(['id', 'company', 'approval_flow', 'division', 'approval_steps'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $requests): void {
                foreach ($requests as $request) {
                    $company = $request->approval_flow === 'lba' ? 'lba' : (string) $request->company;
                    $division = (string) $request->division;
                    $steps = is_string($request->approval_steps)
                        ? json_decode($request->approval_steps, true)
                        : $request->approval_steps;

                    if (! is_array($steps) || $steps === []) {
                        continue;
                    }

                    if ($this->isLegacyDefault($steps, $company)) {
                        $newSteps = ApprovalRouteRegistry::defaultStepsFor($company, $division);

                        if ($newSteps !== []) {
                            DB::table('purchase_requests')
                                ->where('id', $request->id)
                                ->update(['approval_steps' => json_encode($newSteps, JSON_THROW_ON_ERROR)]);
                        }
                    } else {
                        $normalized = ApprovalStepNormalizer::normalize($steps, $company);

                        if ($normalized !== $steps) {
                            DB::table('purchase_requests')
                                ->where('id', $request->id)
                                ->update(['approval_steps' => json_encode($normalized, JSON_THROW_ON_ERROR)]);
                        }
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data migration cannot be reversed as legacy names are deprecated.
    }

    /**
     * Check if the steps match the original legacy default templates.
     *
     * @param  array<int, mixed>  $approvalSteps
     */
    private function isLegacyDefault(array $approvalSteps, string $company): bool
    {
        $approvalSteps = array_values($approvalSteps);
        $approvalStepsWithoutCompany = array_map(
            static fn (array $step): array => array_intersect_key($step, array_flip([
                'stage',
                'approver_type',
                'position',
                'division',
                'signer_name',
            ])),
            array_filter($approvalSteps, 'is_array'),
        );

        if ($company === 'lbi') {
            return $approvalStepsWithoutCompany === [
                [
                    'stage' => 'user',
                    'approver_type' => 'requester',
                    'position' => null,
                    'division' => null,
                    'signer_name' => null,
                ],
                [
                    'stage' => 'finance',
                    'approver_type' => 'position',
                    'position' => 'senior_staff',
                    'division' => 'finance',
                    'signer_name' => null,
                ],
                [
                    'stage' => 'accounting',
                    'approver_type' => 'position',
                    'position' => 'staff',
                    'division' => 'accounting',
                    'signer_name' => null,
                ],
                [
                    'stage' => 'accounting_spv',
                    'approver_type' => 'position',
                    'position' => 'supervisor',
                    'division' => 'accounting',
                    'signer_name' => null,
                ],
                [
                    'stage' => 'director',
                    'approver_type' => 'position',
                    'position' => 'director',
                    'division' => 'bod',
                    'signer_name' => null,
                ],
            ];
        }

        if ($company !== 'lba') {
            return false;
        }

        $approvalSteps = array_slice($approvalStepsWithoutCompany, 1);

        return $approvalSteps !== []
            && collect($approvalSteps)->every(
                fn (array $step): bool => ($step['approver_type'] ?? null) === 'name'
                    && in_array($step['signer_name'] ?? null, self::LEGACY_SIGNER_NAMES_LBA, true),
            );
    }
};
