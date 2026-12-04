<?php

namespace App\Rules;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidApprovalSteps implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $errorMessage = self::validateMessage($value);

        if ($errorMessage !== null) {
            $fail($errorMessage);
        }
    }

    /**
     * Validate an approval steps configuration array.
     *
     * @return string|null Error message when invalid, null when valid.
     */
    public static function validateMessage(mixed $approvalSteps): ?string
    {
        if (! is_array($approvalSteps)) {
            return 'Pengaturan alur persetujuan belum valid. Hubungi admin.';
        }

        $approvalSteps = array_values($approvalSteps);
        $approvalStepsAreArrays = count(array_filter($approvalSteps, 'is_array')) === count($approvalSteps);

        if (! $approvalStepsAreArrays) {
            return 'Pengaturan alur persetujuan belum valid. Hubungi admin.';
        }

        $approvalPositions = array_map(
            static fn (array $step): ?SignaturePosition => is_string($step['stage'] ?? null)
                ? SignaturePosition::tryFrom($step['stage'])
                : null,
            $approvalSteps,
        );

        $approvalStages = array_column($approvalSteps, 'stage');

        if (
            count($approvalPositions) < 2
            || $approvalPositions[0] !== SignaturePosition::User
            || ($approvalSteps[0]['approver_type'] ?? null) !== 'requester'
            || in_array(null, $approvalPositions, true)
            || count(array_unique($approvalStages)) !== count($approvalStages)
        ) {
            return 'Pengaturan alur persetujuan belum valid. Hubungi admin.';
        }

        foreach (array_slice($approvalSteps, 1) as $index => $step) {
            $position = $approvalPositions[$index + 1];
            $companyIsValid = in_array($step['company'] ?? null, ['lbi', 'lba'], true);
            $hasValidApprover = match ($step['approver_type'] ?? null) {
                'position' => filled($step['position'] ?? null) && $companyIsValid,
                'division' => filled($step['division'] ?? null) && $companyIsValid,
                'name' => filled($step['signer_name'] ?? null),
                default => false,
            };

            if (! $hasValidApprover || PurchaseRequestStatus::forSignaturePosition($position) === null) {
                return 'Pengaturan penandatangan pada alur persetujuan belum valid. Hubungi admin.';
            }
        }

        return null;
    }
}
