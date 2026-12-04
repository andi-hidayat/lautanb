<?php

namespace App\Enums;

use App\Services\Approval\ApprovalStepNormalizer;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Modular tuple approval stages for purchase requests.
 */
enum SignaturePosition: string implements HasColor, HasLabel
{
    case User = 'user';

    case HrLba = 'hr.lba';
    case HrLbi = 'hr.lbi';
    case LegalLba = 'legal.lba';
    case LegalLbi = 'legal.lbi';
    case ItLba = 'it.lba';
    case ItLbi = 'it.lbi';
    case PersonalAsistantLBA = 'personal_asistant.lba';
    case PersonalAsistantLBI = 'personal_asistant.lbi';
    case AccountingStaffLba = 'accounting.staff.lba';
    case AccountingStaffLbi = 'accounting.staff.lbi';
    case FinanceSeniorStaffLbi = 'finance.senior_staff.lbi';
    case AccountingSupervisorLbi = 'accounting.supervisor.lbi';
    case MarketingDirectorLba = 'marketing.director.lba';
    case FinanceStaffLba = 'finance.staff.lba';
    case OperationalStaffLba = 'operational.staff.lba';
    case OperationalFleetManagerLba = 'operational_fleet.manager.lba';
    case OperationalFleetDirectorLba = 'operational_fleet.director.lba';
    case CrewingStaffLba = 'crewing.staff.lba';
    case HrSupervisorLbi = 'hr.supervisor.lbi';
    case MarketingStaffLba = 'marketing.staff.lba';
    case ProcurementStaffLba = 'procurement.staff.lba';
    case ProcurementStaffLbi = 'procurement.staff.lbi';
    case MarketingManagerLbi = 'marketing.manager.lbi';
    case PresidentDirectorLba = 'president_director.lba';
    case PresidentDirectorLbi = 'president_director.lbi';

    public function getLabel(): string
    {
        return match ($this) {
            self::User => 'Submitted by',
            self::HrLba => 'HR (LBA)',
            self::HrLbi => 'HR (LBI)',
            self::LegalLba => 'Legal (LBA)',
            self::LegalLbi => 'Legal (LBI)',
            self::ItLba => 'IT (LBA)',
            self::ItLbi => 'IT (LBI)',
            self::PersonalAsistantLBA => 'Personal Assistant (LBA)',
            self::PersonalAsistantLBI => 'Personal Assistant (LBI)',
            self::AccountingStaffLba => 'Accounting Staff (LBA)',
            self::AccountingStaffLbi => 'Accounting Staff (LBI)',
            self::FinanceSeniorStaffLbi => 'Senior Staff Finance (LBI)',
            self::AccountingSupervisorLbi => 'Accounting Supervisor (LBI)',
            self::MarketingDirectorLba => 'Marketing Director (LBA)',
            self::FinanceStaffLba => 'Finance Staff (LBA)',
            self::OperationalStaffLba => 'Operational Staff (LBA)',
            self::OperationalFleetManagerLba => 'Operational & Fleet Manager (LBA)',
            self::OperationalFleetDirectorLba => 'Operational & Fleet Director (LBA)',
            self::CrewingStaffLba => 'Crewing Staff (LBA)',
            self::HrSupervisorLbi => 'HR Supervisor (LBI)',
            self::MarketingStaffLba => 'Marketing Staff (LBA)',
            self::ProcurementStaffLba => 'Procurement Staff (LBA)',
            self::ProcurementStaffLbi => 'Procurement Staff (LBI)',
            self::MarketingManagerLbi => 'Marketing Manager (LBI)',
            self::PresidentDirectorLba => 'President Director (LBA)',
            self::PresidentDirectorLbi => 'President Director (LBI)',
        };
    }

    public function getColor(): string
    {
        if ($this === self::User) {
            return 'gray';
        }

        if (str_contains($this->value, 'director')) {
            return 'primary';
        }

        if (str_contains($this->value, 'supervisor') || str_contains($this->value, 'manager')) {
            return 'success';
        }

        if (str_contains($this->value, 'accounting')) {
            return 'warning';
        }

        if (str_contains($this->value, 'finance')) {
            return 'info';
        }

        return 'gray';
    }

    /**
     * Get the purchase request database column that stores this position's signature.
     */
    public function signatureField(): string
    {
        return str_replace('.', '_', $this->value).'_signature';
    }

    /**
     * Resolve a position from employee division, position, and company tuple.
     */
    public static function fromTuple(?string $division, ?string $position, ?string $company): ?self
    {
        $parts = array_filter(
            [$division, $position, $company],
            static fn (?string $value): bool => filled($value),
        );

        return self::tryFrom(implode('.', array_values($parts)));
    }

    /**
     * Alias for backward compatibility.
     */
    public static function fromEmployeeTuple(?string $division, ?string $position, ?string $company): ?self
    {
        return self::fromTuple($division, $position, $company);
    }

    /**
     * Resolve a configured approval step.
     *
     * @param  array<string, mixed>  $step
     */
    public static function fromApprovalStep(array $step, ?string $company = null): ?self
    {
        return ApprovalStepNormalizer::resolvePositionFromStep($step, $company);
    }

    /**
     * Get all signing positions.
     *
     * @return array<int, self>
     */
    public static function allSigningCases(): array
    {
        return self::cases();
    }

    /**
     * Get the position options for a select form field.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $position) {
            $options[$position->value] = $position->getLabel();
        }

        return $options;
    }

    /**
     * Compatibility helper: all active cases in this enum follow the modular tuple format.
     */
    public function isLegacy(): bool
    {
        return false;
    }
}
