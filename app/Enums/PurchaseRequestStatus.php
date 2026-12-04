<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PurchaseRequestStatus: string implements HasColor, HasLabel
{
    case HrLba = 'hr.lba';
    case HrLbi = 'hr.lbi';
    case LegalLba = 'legal.lba';
    case LegalLbi = 'legal.lbi';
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
    case BodDirectorLbi = 'bod.director.lbi';
    case PresidentDirectorLba = 'president_director.lba';
    case PresidentDirectorLbi = 'president_director.lbi';

    case Approved = 'approved';
    case Rejected = 'rejected';

    case LegacyPendingFinance = 'pending_finance';
    case LegacyPendingAccounting = 'pending_accounting';
    case LegacyPendingAccountingSpv = 'pending_accounting_spv';
    case LegacyPendingDirector = 'pending_director';
    case LegacyPendingReviewer = 'pending_reviewer';
    case LegacyPendingFinanceLba = 'pending_finance_lba';
    case LegacyPendingFinanceSeniorLba = 'pending_finance_senior_lba';
    case LegacyPendingAccountingTax = 'pending_accounting_tax';
    case LegacyPendingOpsFleetManager = 'pending_ops_fleet_manager';
    case LegacyPendingDirectorOne = 'pending_director_one';
    case LegacyPendingDirectorTwo = 'pending_director_two';
    case LegacyPendingDirectorMain = 'pending_director_main';

    public const PendingFinance = self::LegacyPendingFinance;

    public const PendingAccounting = self::LegacyPendingAccounting;

    public const PendingAccountingSpv = self::LegacyPendingAccountingSpv;

    public const PendingDirector = self::LegacyPendingDirector;

    public const PendingReviewer = self::LegacyPendingReviewer;

    public const PendingFinanceLba = self::LegacyPendingFinanceLba;

    public const PendingFinanceSeniorLba = self::LegacyPendingFinanceSeniorLba;

    public const PendingAccountingTax = self::LegacyPendingAccountingTax;

    public const PendingOpsFleetManager = self::LegacyPendingOpsFleetManager;

    public const PendingDirectorOne = self::LegacyPendingDirectorOne;

    public const PendingDirectorTwo = self::LegacyPendingDirectorTwo;

    public const PendingDirectorMain = self::LegacyPendingDirectorMain;

    public function getLabel(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak / Perlu Revisi',
            self::LegacyPendingFinance => 'Pending Senior Finance',
            self::LegacyPendingAccounting => 'Pending Accounting (Staff)',
            self::LegacyPendingAccountingSpv => 'Pending Accounting SPV',
            self::LegacyPendingDirector => 'Pending Direktur',
            self::LegacyPendingReviewer => 'Pending Reviewer',
            self::LegacyPendingFinanceLba => 'Pending Finance LBA',
            self::LegacyPendingFinanceSeniorLba => 'Pending Senior Finance',
            self::LegacyPendingAccountingTax => 'Pending Accounting & Tax',
            self::LegacyPendingOpsFleetManager => 'Pending OPS & Fleet Manager',
            self::LegacyPendingDirectorOne => 'Pending Direktur 1',
            self::LegacyPendingDirectorTwo => 'Pending Direktur 2',
            self::LegacyPendingDirectorMain => 'Pending Direktur Utama',
            default => 'Pending '.(SignaturePosition::tryFrom($this->value)?->getLabel() ?? $this->value),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::Rejected => 'danger',
            default => $this->expectedSignaturePosition()?->getColor() ?? 'gray',
        };
    }

    /**
     * Get the signature position expected to act on this status.
     */
    public function expectedSignaturePosition(): ?SignaturePosition
    {
        $position = SignaturePosition::tryFrom($this->value);

        if ($position !== null) {
            return $position === SignaturePosition::User ? null : $position;
        }

        return null;
    }

    /**
     * Get the pending status for a signature position.
     */
    public static function forSignaturePosition(SignaturePosition $position): ?self
    {
        return self::tryFrom($position->value);
    }

    /**
     * Get every status that requires an approval signature.
     *
     * @return array<int, self>
     */
    public static function approvalStatuses(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $status): bool => $status->expectedSignaturePosition() !== null,
        ));
    }
}
