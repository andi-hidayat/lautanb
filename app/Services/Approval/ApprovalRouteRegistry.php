<?php

namespace App\Services\Approval;

use App\Enums\SignaturePosition;

class ApprovalRouteRegistry
{
    /**
     * Get the default approval steps for the specified company and division.
     *
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}>
     */
    public static function defaultStepsFor(string $company, string $division): array
    {
        if (! in_array($company, ['lbi', 'lba'], true)) {
            return [];
        }

        return $company === 'lba'
            ? self::lbaStepsFor($division)
            : self::lbiStepsFor($division);
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}>
     */
    public static function lbaStepsFor(string $division): array
    {
        $requester = self::requesterStep();

        $routes = [
            'hr' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'ga' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'it' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'personal_assistant' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'accounting' => [
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::MarketingDirectorLba, 'director', 'marketing', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'finance' => [
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'legal' => [
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'operational' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::OperationalFleetDirectorLba, 'director', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lbi'),
            ],
            'crewing' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::HrSupervisorLbi, 'supervisor', 'hr', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::OperationalFleetDirectorLba, 'director', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'marketing' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::MarketingDirectorLba, 'director', 'marketing', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'procurement' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
        ];

        $routes['hrga'] = $routes['hr'];
        $routes['operations'] = $routes['operational'];
        $routes['operasional'] = $routes['operational'];
        $routes['operational_fleet'] = $routes['operational'];
        $routes['ops_crw'] = $routes['crewing'];
        $routes['marcom'] = $routes['marketing'];
        $routes['purchasing'] = $routes['procurement'];

        return isset($routes[$division])
            ? [$requester, ...$routes[$division]]
            : [];
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string}>
     */
    public static function lbiStepsFor(string $division): array
    {
        $requester = self::requesterStep();

        $routes = [
            'hr' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'ga' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'personal_assistant' => [
                self::positionStep(SignaturePosition::FinanceStaffLba, 'staff', 'finance', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLba, 'president_director', null, 'lba'),
            ],
            'it' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],

            'accounting' => [
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'finance' => [
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'legal' => [
                self::positionStep(SignaturePosition::AccountingStaffLba, 'staff', 'accounting', 'lba'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'operational' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'crewing' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::HrSupervisorLbi, 'supervisor', 'hr', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'marketing' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::MarketingManagerLbi, 'manager', 'marketing', 'lbi'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
            'procurement' => [
                self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
                self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
                self::positionStep(SignaturePosition::OperationalFleetManagerLba, 'manager', 'operational_fleet', 'lba'),
                self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', null, 'lbi'),
            ],
        ];

        $routes['hrga'] = $routes['hr'];
        $routes['operations'] = $routes['operational'];
        $routes['operasional'] = $routes['operational'];
        $routes['operational_fleet'] = $routes['operational'];
        $routes['ops_crw'] = $routes['crewing'];
        $routes['marcom'] = $routes['marketing'];
        $routes['purchasing'] = $routes['procurement'];

        if (isset($routes[$division])) {
            return [$requester, ...$routes[$division]];
        }

        return [
            $requester,
            self::positionStep(SignaturePosition::FinanceSeniorStaffLbi, 'senior_staff', 'finance', 'lbi'),
            self::positionStep(SignaturePosition::AccountingStaffLbi, 'staff', 'accounting', 'lbi'),
            self::positionStep(SignaturePosition::AccountingSupervisorLbi, 'supervisor', 'accounting', 'lbi'),
            self::positionStep(SignaturePosition::PresidentDirectorLbi, 'president_director', 'bod', 'lbi'),
        ];
    }

    /**
     * @return array{stage: string, approver_type: string, position: null, division: null, company: null, signer_name: null}
     */
    public static function requesterStep(): array
    {
        return [
            'stage' => SignaturePosition::User->value,
            'approver_type' => 'requester',
            'position' => null,
            'division' => null,
            'signer_name' => null,
        ];
    }

    /**
     * @return array{stage: string, approver_type: string, position: string, division: ?string, company: string, signer_name: null}
     */
    public static function positionStep(SignaturePosition $position, string $employeePosition, ?string $division, string $company): array
    {
        return [
            'stage' => $position->value,
            'approver_type' => 'position',
            'position' => $employeePosition,
            'division' => $division,
            'company' => $company,
            'signer_name' => null,
        ];
    }

    /**
     * @return array{stage: string, approver_type: string, position: null, division: string, company: string, signer_name: null}
     */
    public static function divisionStep(SignaturePosition $position, string $division, string $company): array
    {
        return [
            'stage' => $position->value,
            'approver_type' => 'division',
            'position' => null,
            'division' => $division,
            'company' => $company,
            'signer_name' => null,
        ];
    }
}
