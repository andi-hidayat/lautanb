<?php

namespace App\Services\Approval;

use App\Enums\SignaturePosition;
use App\Models\Employee;

class ApprovalStepNormalizer
{
    /**
     * Normalize approval steps, converting legacy stages and inferring missing employee tuples.
     *
     * @param  array<int, array<string, mixed>>  $approvalSteps
     * @return array<int, array<string, mixed>>
     */
    public static function normalize(array $approvalSteps, ?string $company = null): array
    {
        foreach ($approvalSteps as &$step) {
            if (! is_array($step)) {
                continue;
            }

            if (
                in_array($step['approver_type'] ?? null, ['position', 'division'], true)
                && blank($step['company'] ?? null)
            ) {
                $step['company'] = $company;
            }

            if (($step['approver_type'] ?? null) === 'name' && blank($step['position'] ?? null) && blank($step['division'] ?? null)) {
                $signerName = (string) ($step['signer_name'] ?? '');
                $employee = Employee::query()
                    ->where('name', 'like', $signerName.'%')
                    ->when($step['company'] ?? null, fn ($query, string $expectedCompany) => $query->where('company', $expectedCompany))
                    ->orderBy('id')
                    ->first();

                if ($employee !== null) {
                    $step['position'] = $employee->position;
                    $step['division'] = $employee->division;
                    $step['company'] = $employee->company;
                }
            }

            $position = self::resolvePositionFromStep($step, $company);

            if ($position !== null && ($step['stage'] ?? null) !== $position->value) {
                $step['legacy_stage'] ??= $step['stage'] ?? null;
                $step['stage'] = $position->value;
            }
        }
        unset($step);

        return $approvalSteps;
    }

    /**
     * Resolve a position from an approval step, falling back to employee tuple matching when needed.
     *
     * @param  array<string, mixed>  $step
     */
    public static function resolvePositionFromStep(array $step, ?string $company = null): ?SignaturePosition
    {
        if (($step['approver_type'] ?? null) === 'requester') {
            return SignaturePosition::User;
        }

        $stage = is_string($step['stage'] ?? null)
            ? SignaturePosition::tryFrom($step['stage'])
            : null;

        if ($stage !== null) {
            return $stage;
        }

        return SignaturePosition::fromTuple(
            is_string($step['division'] ?? null) ? $step['division'] : null,
            is_string($step['position'] ?? null) ? $step['position'] : null,
            is_string($step['company'] ?? null) ? $step['company'] : $company,
        );
    }
}
