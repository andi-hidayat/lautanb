<?php

namespace App\Models;

use App\Enums\SignaturePosition;
use App\Rules\ValidApprovalSteps;
use App\Services\Approval\ApprovalRouteRegistry;
use App\Services\Approval\ApprovalStepNormalizer;
use App\Services\Approval\ApprovalStepResolver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

#[Fillable([
    'division',
    'document_number',
    'revision_number',
    'effective_date',
    'number_prefix',
    'next_number',
    'sequence_year',
    'service_order_next_number',
    'service_order_sequence_year',
    'company',
    'approval_steps',
])]
class PurchaseRequestDocumentSetting extends Model
{
    private const array COMPANY_CODES = [
        'lbi' => 'LBI',
        'lba' => 'LBA',
    ];

    private const array DIVISION_CODES = [
        'finance' => 'FIN',
        'accounting' => 'ACC',
        'hr' => 'HR',
        'ga' => 'GA',
        'it' => 'IT',
        'legal' => 'LEG',
        'marketing' => 'MKT',
        'sales' => 'SAL',
        'secretary' => 'SEC',
        'personal_assistant' => 'PA',
        'logistic' => 'LOG',
        'hse' => 'HSE',
        'operational' => 'OPS',
        'operational_fleet' => 'OPF',
        'crewing' => 'CRW',
        'ops_crw' => 'OPC',
        'procurement' => 'PRC',
        'technical' => 'TEC',
        'auditor' => 'AUD',
        'bod' => 'BOD',
    ];

    private const array ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public const array DIVISIONS = [
        'finance' => 'Finance',
        'accounting' => 'Accounting',
        'hr' => 'HR',
        'ga' => 'GA',
        'it' => 'IT',
        'legal' => 'Legal',
        'marketing' => 'Marketing',
        'sales' => 'Sales',
        'secretary' => 'Secretary',
        'personal_assistant' => 'Personal Assistant',
        'logistic' => 'Logistic',
        'hse' => 'HSE',
        'operational' => 'Operational',
        'operational_fleet' => 'Operational Fleet',
        'crewing' => 'Crewing',
        'ops_crw' => 'Operations and Crewing',
        'procurement' => 'Procurement',
        'technical' => 'Technical',
        'auditor' => 'Auditor',
        'bod' => 'BOD',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'next_number' => 'integer',
            'sequence_year' => 'integer',
            'service_order_next_number' => 'integer',
            'service_order_sequence_year' => 'integer',
            'approval_steps' => 'array',
        ];
    }

    /**
     * Get the configured short code for a division.
     */
    public static function divisionCodeFor(string $division): string
    {
        return self::DIVISION_CODES[$division]
            ?? throw new InvalidArgumentException('Kode divisi untuk penomoran dokumen tidak tersedia.');
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string, legacy_stage?: string}>
     */
    public function approvalSteps(): array
    {
        $approvalSteps = $this->getAttribute('approval_steps');

        if (is_array($approvalSteps) && $approvalSteps !== []) {
            return ApprovalStepNormalizer::normalize($approvalSteps, (string) $this->company);
        }

        try {
            $workflow = PurchaseRequestApprovalWorkflow::query()
                ->where('company', (string) $this->company)
                ->where('division', (string) $this->division)
                ->first();

            if ($workflow) {
                return $workflow->approvalSteps();
            }
        } catch (\Throwable) {
            // Fallback if table doesn't exist yet or connection is unavailable
        }

        return self::defaultApprovalStepsFor((string) $this->company, (string) $this->division);
    }

    /**
     * @return array<int, SignaturePosition>
     */
    public function signingPositions(): array
    {
        return ApprovalStepResolver::positionsFromSteps($this->approvalSteps());
    }

    /**
     * @return array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}|null
     */
    public function approvalStep(SignaturePosition $position): ?array
    {
        foreach ($this->approvalSteps() as $step) {
            if (($step['stage'] ?? null) === $position->value) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Get the configured employee name for an approval stage.
     */
    public function signerName(SignaturePosition $position): ?string
    {
        $step = $this->approvalStep($position);

        return $step === null ? null : ApprovalStepResolver::signerNameForStep($step, (string) $this->company);
    }

    /**
     * Format the purchase request number for this document setting.
     */
    public function formatPurchaseRequestNumber(?int $sequence = null, ?int $year = null): string
    {
        $year ??= today()->year;
        $sequence ??= ($this->sequence_year === $year ? $this->next_number : 1);

        $companyCode = self::COMPANY_CODES[$this->company]
            ?? throw new InvalidArgumentException('Kode perusahaan untuk penomoran PR tidak tersedia.');
        $divisionCode = self::DIVISION_CODES[$this->division]
            ?? throw new InvalidArgumentException('Kode divisi untuk penomoran PR tidak tersedia.');

        return implode('/', [
            str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            $companyCode,
            $divisionCode,
            self::ROMAN_MONTHS[today()->month],
            substr((string) $year, -2),
        ]);
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}>
     */
    public static function defaultApprovalStepsFor(string $company, string $division): array
    {
        return ApprovalRouteRegistry::defaultStepsFor($company, $division);
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}>
     */
    public static function approvalStepsFor(string $company, string $division): array
    {
        $workflow = PurchaseRequestApprovalWorkflow::query()
            ->where('company', $company)
            ->where('division', $division)
            ->first();

        if ($workflow) {
            return $workflow->approvalSteps();
        }

        $setting = self::query()
            ->where('company', $company)
            ->where('division', $division)
            ->first();

        return $setting?->approvalSteps() ?? self::defaultApprovalStepsFor($company, $division);
    }

    /**
     * @return array<int, SignaturePosition>
     */
    public static function signingPositionsFor(string $company, string $division): array
    {
        return ApprovalStepResolver::positionsFromSteps(self::approvalStepsFor($company, $division));
    }

    /**
     * @return array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}|null
     */
    public static function approvalStepFor(string $company, string $division, SignaturePosition $position): ?array
    {
        foreach (self::approvalStepsFor($company, $division) as $step) {
            if (($step['stage'] ?? null) === $position->value) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Get approval stages that the user is configured to sign.
     *
     * @return array<int, SignaturePosition>
     */
    public static function approvalPositionsForUser(User $user): array
    {
        return ApprovalStepResolver::approvalPositionsForUser($user);
    }

    /**
     * Normalize approval steps using the ApprovalStepNormalizer service.
     *
     * @param  array<int, array<string, mixed>>  $approvalSteps
     * @return array<int, array<string, mixed>>
     */
    public static function normalizeApprovalSteps(array $approvalSteps, ?string $company = null): array
    {
        return ApprovalStepNormalizer::normalize($approvalSteps, $company);
    }

    /**
     * Validate approval steps using the ValidApprovalSteps rule.
     */
    public static function approvalStepsValidationMessage(mixed $approvalSteps): ?string
    {
        return ValidApprovalSteps::validateMessage($approvalSteps);
    }

    /**
     * Check whether an approval step matches the given user.
     *
     * @param  array<string, mixed>  $step
     */
    public static function stepMatchesUser(array $step, User $user, ?string $company = null): bool
    {
        return ApprovalStepResolver::stepMatchesUser($step, $user, $company);
    }

    /**
     * Get the configured signer name for an approval step.
     *
     * @param  array<string, mixed>  $step
     */
    public static function signerNameForStep(array $step, ?string $company = null): ?string
    {
        return ApprovalStepResolver::signerNameForStep($step, $company);
    }
}
