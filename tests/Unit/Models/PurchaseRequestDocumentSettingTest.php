<?php

namespace Tests\Unit\Models;

use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Tests\TestCase;

class PurchaseRequestDocumentSettingTest extends TestCase
{
    public function test_purchase_request_number_uses_the_company_division_roman_month_and_two_digit_year(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $setting = new PurchaseRequestDocumentSetting([
            'company' => 'lbi',
            'division' => 'procurement',
            'number_prefix' => 'CUSTOM/PROCUREMENT',
            'next_number' => 46,
            'sequence_year' => 2026,
        ]);

        $this->assertSame('046/LBI/PRC/IX/26', $setting->formatPurchaseRequestNumber());
    }

    public function test_purchase_request_number_restarts_at_one_after_a_new_year_begins(): void
    {
        $this->travelTo('2026-01-15 10:00:00');
        $setting = new PurchaseRequestDocumentSetting([
            'company' => 'lba',
            'division' => 'finance',
            'number_prefix' => 'CUSTOM/FINANCE',
            'next_number' => 46,
            'sequence_year' => 2025,
        ]);

        $this->assertSame('001/LBA/FIN/I/26', $setting->formatPurchaseRequestNumber());
    }

    public function test_lba_finance_requests_follow_the_employee_approval_workflow(): void
    {
        $stages = array_column(
            PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lba', 'finance'),
            'stage',
        );

        $this->assertSame([
            'user',
            'finance.senior_staff.lbi',
            'accounting.supervisor.lbi',
            'president_director.lbi',
        ], $stages);
    }

    public function test_operational_lba_requests_include_ops_and_both_director_stages(): void
    {
        $stages = array_column(
            PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lba', 'operational'),
            'stage',
        );

        $this->assertSame([
            'user',
            'finance.staff.lba',
            'finance.senior_staff.lbi',
            'accounting.supervisor.lbi',
            'operational_fleet.manager.lba',
            'operational_fleet.director.lba',
            'president_director.lba',
        ], $stages);
    }

    public function test_ops_crw_uses_the_crewing_lba_approval_workflow(): void
    {
        $stages = array_column(
            PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lba', 'ops_crw'),
            'stage',
        );

        $this->assertSame([
            'user',
            'finance.staff.lba',
            'finance.senior_staff.lbi',
            'hr.supervisor.lbi',
            'accounting.supervisor.lbi',
            'operational_fleet.manager.lba',
            'operational_fleet.director.lba',
            'president_director.lba',
        ], $stages);
    }

    public function test_lbi_operational_requests_use_the_configured_employee_sequence(): void
    {
        $stages = array_column(
            PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lbi', 'operational'),
            'stage',
        );

        $this->assertSame([
            'user',
            'accounting.staff.lbi',
            'finance.senior_staff.lbi',
            'accounting.supervisor.lbi',
            'operational_fleet.manager.lba',
            'president_director.lbi',
        ], $stages);
    }

    public function test_approver_steps_keep_the_employee_company_and_tuple(): void
    {
        $steps = PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lbi', 'crewing');

        $this->assertSame([
            ['stage' => 'accounting.staff.lbi', 'approver_type' => 'position', 'position' => 'staff', 'division' => 'accounting', 'company' => 'lbi'],
            ['stage' => 'finance.senior_staff.lbi', 'approver_type' => 'position', 'position' => 'senior_staff', 'division' => 'finance', 'company' => 'lbi'],
            ['stage' => 'hr.supervisor.lbi', 'approver_type' => 'position', 'position' => 'supervisor', 'division' => 'hr', 'company' => 'lbi'],
            ['stage' => 'accounting.supervisor.lbi', 'approver_type' => 'position', 'position' => 'supervisor', 'division' => 'accounting', 'company' => 'lbi'],
            ['stage' => 'operational_fleet.manager.lba', 'approver_type' => 'position', 'position' => 'manager', 'division' => 'operational_fleet', 'company' => 'lba'],
            ['stage' => 'president_director.lbi', 'approver_type' => 'position', 'position' => 'president_director', 'division' => null, 'company' => 'lbi'],
        ], array_map(
            static fn (array $step): array => array_intersect_key($step, array_flip([
                'stage',
                'approver_type',
                'position',
                'division',
                'company',
            ])),
            array_slice($steps, 1),
        ));
    }

    public function test_a_setting_without_approval_steps_uses_the_configured_defaults(): void
    {
        $setting = new PurchaseRequestDocumentSetting([
            'company' => 'lbi',
            'division' => 'operational',
            'approval_steps' => null,
        ]);

        $stages = array_column($setting->approvalSteps(), 'stage');

        $this->assertSame([
            'user',
            'accounting.staff.lbi',
            'finance.senior_staff.lbi',
            'accounting.supervisor.lbi',
            'operational_fleet.manager.lba',
            'president_director.lbi',
        ], $stages);
    }

    public function test_saved_approval_steps_are_normalized_with_company_and_stage(): void
    {
        $setting = new PurchaseRequestDocumentSetting([
            'company' => 'lba',
            'division' => 'finance',
            'approval_steps' => [
                ['stage' => 'user', 'approver_type' => 'requester', 'position' => null, 'division' => null, 'signer_name' => null],
                ['stage' => 'custom', 'approver_type' => 'position', 'position' => 'staff', 'division' => 'finance', 'company' => null, 'signer_name' => null],
            ],
        ]);

        $steps = $setting->approvalSteps();

        $this->assertSame('staff', $steps[1]['position']);
        $this->assertSame('finance', $steps[1]['division']);
        $this->assertSame('lba', $steps[1]['company']);
        $this->assertSame('finance.staff.lba', $steps[1]['stage']);
    }

    public function test_a_position_approver_must_match_the_employee_company(): void
    {
        $user = new User;
        $user->setRelation('employee', new Employee([
            'company' => 'lbi',
            'position' => 'staff',
            'division' => 'accounting',
        ]));

        $step = [
            'stage' => 'accounting_tax',
            'approver_type' => 'position',
            'position' => 'staff',
            'division' => 'accounting',
            'company' => 'lba',
            'signer_name' => null,
        ];

        $this->assertFalse(PurchaseRequestDocumentSetting::stepMatchesUser($step, $user));
        $this->assertTrue(PurchaseRequestDocumentSetting::stepMatchesUser([
            ...$step,
            'company' => 'lbi',
        ], $user));
    }

    public function test_lba_signer_name_matches_case_insensitively_and_allows_a_name_suffix(): void
    {
        $user = new User;
        $user->setRelation('employee', new Employee(['name' => 'Dhya Finance']));

        $this->assertTrue(PurchaseRequestDocumentSetting::stepMatchesUser([
            'stage' => 'finance_lba',
            'approver_type' => 'name',
            'position' => null,
            'division' => null,
            'signer_name' => 'dhya',
        ], $user));
    }

    public function test_approval_workflow_must_start_with_the_requester(): void
    {
        $approvalSteps = PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lbi', 'it');
        $approvalSteps[0]['stage'] = 'reviewer';

        $this->assertSame(
            'Pengaturan alur persetujuan belum valid. Hubungi admin.',
            PurchaseRequestDocumentSetting::approvalStepsValidationMessage($approvalSteps),
        );
    }

    public function test_approval_workflow_requires_a_valid_approver_for_each_stage(): void
    {
        $approvalSteps = PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lbi', 'it');
        $approvalSteps[1]['signer_name'] = null;
        $approvalSteps[1]['position'] = null;
        $approvalSteps[1]['approver_type'] = 'name';

        $this->assertSame(
            'Pengaturan penandatangan pada alur persetujuan belum valid. Hubungi admin.',
            PurchaseRequestDocumentSetting::approvalStepsValidationMessage($approvalSteps),
        );
    }

    public function test_approval_workflow_cannot_repeat_a_stage(): void
    {
        $approvalSteps = PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lbi', 'it');
        $approvalSteps[2]['stage'] = $approvalSteps[1]['stage'];

        $this->assertSame(
            'Pengaturan alur persetujuan belum valid. Hubungi admin.',
            PurchaseRequestDocumentSetting::approvalStepsValidationMessage($approvalSteps),
        );
    }
}
