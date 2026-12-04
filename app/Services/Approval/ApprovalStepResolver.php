<?php

namespace App\Services\Approval;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Models\Employee;
use App\Models\PurchaseRequestApprovalWorkflow;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;

class ApprovalStepResolver
{
    /**
     * Convert an array of approval step arrays into SignaturePosition instances.
     *
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, SignaturePosition>
     */
    public static function positionsFromSteps(array $steps): array
    {
        return array_values(array_filter(array_map(
            static fn (array $step): ?SignaturePosition => is_string($step['stage'] ?? null)
                ? SignaturePosition::tryFrom($step['stage'])
                : null,
            $steps,
        )));
    }

    /**
     * Check whether an approval step matches the given user.
     *
     * @param  array<string, mixed>  $step
     */
    public static function stepMatchesUser(array $step, User $user, ?string $company = null): bool
    {
        $expectedCompany = $step['company'] ?? $company;

        return match ($step['approver_type'] ?? null) {
            'name' => (! isset($step['company']) || $user->belongsToCompany($step['company']))
                && self::userNameMatches($user, (string) ($step['signer_name'] ?? '')),
            'position' => $user->position === ($step['position'] ?? null)
                && (($step['division'] ?? null) === null || $user->belongsToDivision($step['division']))
                && ($expectedCompany === null || $user->belongsToCompany($expectedCompany)),
            'division' => $user->belongsToDivision($step['division'] ?? null)
                && ($expectedCompany === null || $user->belongsToCompany($expectedCompany)),
            default => false,
        };
    }

    /**
     * Get the signer display name configured for an approval step.
     *
     * @param  array<string, mixed>  $step
     */
    public static function signerNameForStep(array $step, ?string $company = null): ?string
    {
        if (($step['approver_type'] ?? null) === 'name') {
            $signerName = (string) ($step['signer_name'] ?? '');

            return Employee::query()
                ->where('name', 'like', $signerName.'%')
                ->when($step['company'] ?? null, fn ($query, string $expectedCompany) => $query->where(function ($q) use ($expectedCompany) {
                    $q->where('company', $expectedCompany)
                        ->orWhereJsonContains('additional_companies', $expectedCompany)
                        ->orWhereHas('user', fn ($u) => $u->where('can_sign_pr_'.$expectedCompany, true));
                }))
                ->orderBy('id')
                ->value('name')
                ?? $signerName;
        }

        $expectedCompany = $step['company'] ?? $company;

        if (($step['approver_type'] ?? null) === 'position') {
            return Employee::query()
                ->where('position', $step['position'] ?? null)
                ->when($step['division'] ?? null, fn ($query, string $division) => $query->where(function ($q) use ($division) {
                    $q->where('division', $division)
                        ->orWhereJsonContains('additional_divisions', $division);
                }))
                ->when($expectedCompany !== null, fn ($query) => $query->where(function ($q) use ($expectedCompany) {
                    $q->where('company', $expectedCompany)
                        ->orWhereJsonContains('additional_companies', $expectedCompany)
                        ->orWhereHas('user', fn ($u) => $u->where('can_sign_pr_'.$expectedCompany, true));
                }))
                ->orderBy('id')
                ->value('name');
        }

        if (($step['approver_type'] ?? null) === 'division') {
            return Employee::query()
                ->where(function ($q) use ($step) {
                    $q->where('division', $step['division'] ?? null)
                        ->orWhereJsonContains('additional_divisions', $step['division'] ?? null);
                })
                ->when($expectedCompany !== null, fn ($query) => $query->where(function ($q) use ($expectedCompany) {
                    $q->where('company', $expectedCompany)
                        ->orWhereJsonContains('additional_companies', $expectedCompany)
                        ->orWhereHas('user', fn ($u) => $u->where('can_sign_pr_'.$expectedCompany, true));
                }))
                ->orderBy('id')
                ->value('name');
        }

        return null;
    }

    /**
     * Get all signature positions that the user is configured to sign across document settings.
     *
     * @return array<int, SignaturePosition>
     */
    public static function approvalPositionsForUser(User $user): array
    {
        $positions = [];

        try {
            $sources = PurchaseRequestApprovalWorkflow::query()->get();
        } catch (\Throwable) {
            $sources = collect();
        }

        if ($sources->isEmpty()) {
            $sources = PurchaseRequestDocumentSetting::query()->get();
        }

        foreach ($sources as $setting) {
            if (! $user->canSignPurchaseRequestsFor((string) $setting->company)) {
                continue;
            }

            foreach ($setting->approvalSteps() as $step) {
                if (! self::stepMatchesUser($step, $user, (string) $setting->company)) {
                    continue;
                }

                $position = SignaturePosition::tryFrom($step['stage']);

                if ($position !== null && PurchaseRequestStatus::forSignaturePosition($position) !== null) {
                    $positions[] = $position;
                }
            }
        }

        return array_values(array_unique($positions, SORT_REGULAR));
    }

    private static function userNameMatches(User $user, string $signerName): bool
    {
        $expectedName = mb_strtolower(trim($signerName));
        $userName = mb_strtolower(trim((string) $user->name));

        return $expectedName !== ''
            && ($userName === $expectedName || str_starts_with($userName, $expectedName.' '));
    }
}
