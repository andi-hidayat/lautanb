<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\EditPurchaseRequest;
use App\Models\Employee;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestType;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseRequestSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_create_page_shows_the_five_signature_pads_in_order(): void
    {
        $this->actingAs($this->userWithPosition(SignaturePosition::User));

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertSee('Signatures')
            ->assertSeeInOrder([
                'Submitted by',
                'finance.senior_staff.lbi',
                'accounting.staff.lbi',
                'accounting.supervisor.lbi',
                'president_director.lbi',
            ])
            ->assertSee('data-signature-count="5"', escape: false)
            ->assertFormFieldExists('user_signature')
            ->assertFormFieldExists('finance_senior_staff_lbi_signature')
            ->assertFormFieldExists('accounting_staff_lbi_signature')
            ->assertFormFieldExists('accounting_supervisor_lbi_signature')
            ->assertFormFieldExists('president_director_lbi_signature')
            ->assertFormFieldEnabled('user_signature')
            ->assertFormFieldDisabled('finance_senior_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_supervisor_lbi_signature')
            ->assertFormFieldDisabled('president_director_lbi_signature')
            ->assertFormComponentActionEnabled('user_signature', 'use_profile_user')
            ->assertFormComponentActionDoesNotExist('finance_senior_staff_lbi_signature', 'use_profile_finance.senior_staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_staff_lbi_signature', 'use_profile_accounting.staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_supervisor_lbi_signature', 'use_profile_accounting.supervisor.lbi')
            ->assertFormComponentActionDoesNotExist('president_director_lbi_signature', 'use_profile_president_director.lbi');
    }

    public function test_the_create_page_shows_all_lba_signature_pads_for_an_operational_request(): void
    {
        $user = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'company' => 'lba',
                'division' => 'operational',
            ])->id,
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => true,
            'can_sign_pr_lbi' => false,
            'can_sign_pr_lba' => true,
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertSeeInOrder([
                'Submitted by',
                'operational.staff.lba',
                'finance.staff.lba',
                'finance.senior_staff.lbi',
                'accounting.supervisor.lbi',
                'operational_fleet.manager.lba',
                'operational_fleet.director.lba',
                'president_director.lba',
            ])
            ->assertFormFieldExists('user_signature')
            ->assertFormFieldExists('operational_staff_lba_signature')
            ->assertFormFieldExists('finance_staff_lba_signature')
            ->assertFormFieldExists('finance_senior_staff_lbi_signature')
            ->assertFormFieldExists('accounting_supervisor_lbi_signature')
            ->assertFormFieldExists('operational_fleet_manager_lba_signature')
            ->assertFormFieldExists('operational_fleet_director_lba_signature')
            ->assertFormFieldExists('president_director_lba_signature');
    }

    public function test_signature_fields_update_when_the_company_changes_on_create(): void
    {
        $user = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'company' => 'lbi',
                'division' => 'operational',
            ])->id,
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => true,
            'can_sign_pr_lbi' => true,
            'can_sign_pr_lba' => true,
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertSeeInOrder([
                'operational.staff.lba',
                'accounting.staff.lbi',
                'finance.senior_staff.lbi',
                'accounting.supervisor.lbi',
                'operational_fleet.manager.lba',
                'president_director.lbi',
            ])
            ->set('data.company', 'lba')
            ->assertSeeInOrder([
                'operational.staff.lba',
                'finance.staff.lba',
                'finance.senior_staff.lbi',
                'accounting.supervisor.lbi',
                'operational_fleet.manager.lba',
                'operational_fleet.director.lba',
                'president_director.lba',
            ]);
    }

    public function test_signer_name_uses_the_selected_company_and_division(): void
    {
        $requester = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'company' => 'lba',
                'additional_companies' => ['lbi'],
                'division' => 'personal_assistant',
                'additional_divisions' => ['it'],
            ])->id,
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => true,
        ]);
        Employee::factory()->create([
            'name' => 'Kabal Yudhanegara',
            'company' => 'lbi',
            'division' => 'bod',
            'position' => 'president_director',
        ]);

        $this->actingAs($requester);

        $component = Livewire::test(CreatePurchaseRequest::class)
            ->set('data.company', 'lbi')
            ->set('data.division', 'it')
            ->assertFormSet([
                'company' => 'lbi',
                'division' => 'it',
            ]);

        $component->assertSee('Kabal Yudhanegara');
    }

    public function test_the_signer_name_uses_the_exact_employee_tuple_and_company(): void
    {
        $requester = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'LBA Operational Requester',
                'company' => 'lba',
                'division' => 'operational',
                'position' => 'manager',
            ])->id,
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => true,
        ]);
        Employee::factory()->create([
            'name' => 'Wrong Company Operational Staff',
            'company' => 'lbi',
            'division' => 'operational',
            'position' => 'staff',
        ]);
        $signers = [
            ['Operational Staff LBA', 'staff', 'operational', 'lba'],
            ['Finance Staff LBA', 'staff', 'finance', 'lba'],
            ['Senior Finance LBI', 'senior_staff', 'finance', 'lbi'],
            ['Accounting Supervisor LBI', 'supervisor', 'accounting', 'lbi'],
            ['Fleet Manager LBA', 'manager', 'operational_fleet', 'lba'],
            ['Fleet Director LBA', 'director', 'operational_fleet', 'lba'],
            ['President Director LBA', 'president_director', null, 'lba'],
        ];

        foreach ($signers as [$name, $position, $division, $company]) {
            Employee::factory()->create([
                'name' => $name,
                'position' => $position,
                'division' => $division,
                'company' => $company,
            ]);
        }

        $this->actingAs($requester);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertSeeInOrder([
                'Operational Staff LBA',
                'Finance Staff LBA',
                'Senior Finance LBI',
                'Accounting Supervisor LBI',
                'Fleet Manager LBA',
                'Fleet Director LBA',
                'President Director LBA',
            ])
            ->assertDontSee('Wrong Company Operational Staff');
    }

    public function test_a_division_only_step_shows_an_employee_from_the_request_company(): void
    {
        Employee::factory()->create([
            'name' => 'HR Employee LBA',
            'company' => 'lba',
            'division' => 'hr',
            'position' => 'staff',
        ]);
        Employee::factory()->create([
            'name' => 'HR Employee LBI',
            'company' => 'lbi',
            'division' => 'hr',
            'position' => 'manager',
        ]);
        $requester = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'HR Requester LBI',
                'company' => 'lbi',
                'division' => 'hr',
            ])->id,
        ]);
        $this->actingAs($requester);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertSee('HR Employee LBI')
            ->assertDontSee('HR Employee LBA');
    }

    public function test_the_create_page_shows_each_signers_name_and_hides_undo_actions(): void
    {
        $requester = $this->userWithEmployee('Requester Name', 'staff', 'sales');
        $this->userWithEmployee('Finance Senior Name', 'senior_staff', 'finance');
        $this->userWithEmployee('Accounting Staff Name', 'staff', 'accounting');
        $this->userWithEmployee('Accounting Supervisor Name', 'supervisor', 'accounting');
        $this->userWithEmployee('Director Name', 'director', 'bod');

        $this->actingAs($requester);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertSeeInOrder([
                'Requester Name',
                'Finance Senior Name',
                'Accounting Staff Name',
                'Accounting Supervisor Name',
                'Director Name',
            ])
            ->assertSee('signature-pad-signer-name')
            ->assertFormComponentActionVisible('user_signature', 'clear')
            ->assertFormComponentActionHidden('user_signature', 'undo')
            ->assertFormComponentActionHidden('finance_senior_staff_lbi_signature', 'undo')
            ->assertFormComponentActionHidden('accounting_staff_lbi_signature', 'undo')
            ->assertFormComponentActionHidden('accounting_supervisor_lbi_signature', 'undo')
            ->assertFormComponentActionHidden('bod_director_lbi_signature', 'undo');
    }

    public function test_the_signed_by_name_falls_back_to_the_logged_in_user_when_requester_is_unset(): void
    {
        $this->actingAs($this->userWithEmployee('Andi Hidayat', 'staff', 'sales'));

        Livewire::test(CreatePurchaseRequest::class)
            ->set('data.requested_by', null)
            ->assertSee('Andi Hidayat');
    }

    public function test_when_user_signs_on_create_actions_on_finance_accounting_spv_and_director_are_inactive(): void
    {
        $this->actingAs($this->userWithPosition(SignaturePosition::User));

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->fillForm([
                'user_signature' => $this->signature('user'),
            ])
            ->assertFormFieldEnabled('user_signature')
            ->assertFormFieldDisabled('finance_senior_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_supervisor_lbi_signature')
            ->assertFormFieldDisabled('bod_director_lbi_signature')
            ->assertFormComponentActionEnabled('user_signature', 'clear_manual_user')
            ->assertFormComponentActionDoesNotExist('finance_senior_staff_lbi_signature', 'use_profile_finance.senior_staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_staff_lbi_signature', 'use_profile_accounting.staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_supervisor_lbi_signature', 'use_profile_accounting.supervisor.lbi')
            ->assertFormComponentActionDoesNotExist('bod_director_lbi_signature', 'use_profile_bod.director.lbi')
            ->assertFormComponentActionDoesNotExist('finance_senior_staff_lbi_signature', 'clear_manual_finance.senior_staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_staff_lbi_signature', 'clear_manual_accounting.staff.lbi')
            ->assertFormComponentActionDoesNotExist('accounting_supervisor_lbi_signature', 'clear_manual_accounting.supervisor.lbi')
            ->assertFormComponentActionDoesNotExist('bod_director_lbi_signature', 'clear_manual_bod.director.lbi');
    }

    public function test_manual_mode_allows_signing_with_large_modal_canvas(): void
    {
        $this->actingAs($this->userWithPosition(SignaturePosition::User));

        $signature = $this->signature('manual_signature');

        Livewire::test(CreatePurchaseRequest::class)
            ->callFormComponentAction('user_signature', 'clear_manual_user', data: [
                'manual_signature' => $signature,
            ])
            ->assertHasNoFormComponentActionErrors()
            ->assertFormSet([
                'user_signature' => $signature,
            ]);
    }

    public function test_a_position_can_only_sign_after_the_previous_position_has_signed(): void
    {
        $request = $this->createPurchaseRequest([
            'user_signature' => $this->signature(),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);

        $this->actingAs($this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi));

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('user_signature')
            ->assertFormFieldEnabled('finance_senior_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_supervisor_lbi_signature')
            ->assertFormFieldDisabled('bod_director_lbi_signature');
    }

    public function test_a_position_can_save_its_signature_and_advance_status(): void
    {
        $request = $this->createPurchaseRequest([
            'user_signature' => $this->signature(),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);

        $this->actingAs($this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi));

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->fillForm([
                'title' => $request->title,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'finance_senior_staff_lbi_signature' => $this->signature('finance'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $request->refresh();

        $this->assertTrue($request->hasSignature(SignaturePosition::FinanceSeniorStaffLbi));
        $this->assertEquals(PurchaseRequestStatus::AccountingStaffLbi, $request->status);
    }

    public function test_lba_approvers_need_lba_signature_permission(): void
    {
        $approver = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Dhya',
                'company' => 'lba',
                'position' => 'staff',
                'division' => 'operational',
            ])->id,
            'can_sign_pr_lba' => false,
        ]);
        $request = $this->createPurchaseRequest([
            'company' => 'lba',
            'approval_flow' => 'lba',
            'division' => 'operational',
            'user_signature' => $this->signature('requester'),
            'status' => PurchaseRequestStatus::OperationalStaffLba,
        ]);

        $this->assertFalse($request->canBeApprovedBy($approver));

        $approver->update(['can_sign_pr_lba' => true]);

        $this->assertTrue($request->canBeApprovedBy($approver));
    }

    public function test_a_signature_cannot_be_changed_after_it_has_been_signed(): void
    {
        $request = $this->createPurchaseRequest([
            'user_signature' => $this->signature(),
            'finance_senior_staff_lbi_signature' => $this->signature('finance'),
            'status' => PurchaseRequestStatus::AccountingStaffLbi,
        ]);

        $this->actingAs($this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi));

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('user_signature')
            ->assertFormFieldDisabled('finance_senior_staff_lbi_signature')
            ->assertFormFieldDisabled('accounting_staff_lbi_signature');
    }

    public function test_multi_level_approval_flow_and_rejection(): void
    {
        $requester = $this->userWithEmployee('Pemohon', 'staff', 'sales');
        $finance = $this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi);
        $accountingStaff = $this->userWithPosition(SignaturePosition::AccountingStaffLbi);
        $spv = $this->userWithPosition(SignaturePosition::AccountingSupervisorLbi);
        $director = $this->userWithPosition(SignaturePosition::BodDirectorLbi);

        $request = $this->createPurchaseRequest([
            'requested_by' => $requester->id,
            'user_signature' => $this->signature('requester'),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);

        $this->assertSame('lbi', $request->company);
        $this->assertTrue($request->hasSignature(SignaturePosition::User));
        $this->assertTrue($finance->canSignPurchaseRequestsFor('lbi'));
        $this->assertTrue($request->userMatchesPosition($finance, SignaturePosition::FinanceSeniorStaffLbi));

        // 1. Finance approves -> moves to Accounting staff
        $this->assertTrue($request->canBeApprovedBy($finance));
        $request->approve($finance, $this->signature('finance'));
        $this->assertEquals(PurchaseRequestStatus::AccountingStaffLbi, $request->status);

        // 2. Accounting staff approves -> moves to accounting supervisor
        $this->assertTrue($request->canBeApprovedBy($accountingStaff));
        $request->approve($accountingStaff, $this->signature('accounting_staff'));
        $this->assertEquals(PurchaseRequestStatus::AccountingSupervisorLbi, $request->status);

        // 3. Accounting SPV rejects with reason
        $this->assertTrue($request->canBeRejectedBy($spv));
        $request->reject($spv, 'Harga satuan terlalu mahal, mohon negosiasi ulang');
        $this->assertSame(PurchaseRequestStatus::Rejected, $request->status);
        $this->assertSame('Harga satuan terlalu mahal, mohon negosiasi ulang', $request->rejection_reason);
        $this->assertSame($spv->id, $request->rejected_by);
        $this->assertDatabaseHas('purchase_request_approval_histories', [
            'purchase_request_id' => $request->id,
            'round' => 1,
            'stage' => SignaturePosition::FinanceSeniorStaffLbi->value,
            'action' => 'approved',
            'signature' => $this->signature('finance'),
        ]);
        $this->assertDatabaseHas('purchase_request_approval_histories', [
            'purchase_request_id' => $request->id,
            'round' => 1,
            'stage' => SignaturePosition::AccountingStaffLbi->value,
            'action' => 'approved',
            'signature' => $this->signature('accounting_staff'),
        ]);
        $this->assertDatabaseHas('purchase_request_approval_histories', [
            'purchase_request_id' => $request->id,
            'round' => 1,
            'stage' => SignaturePosition::AccountingSupervisorLbi->value,
            'action' => 'rejected',
            'actor_id' => $spv->id,
            'comments' => 'Harga satuan terlalu mahal, mohon negosiasi ulang',
        ]);

        // 4. Requester resubmits -> returns to finance
        $this->assertTrue($request->canBeResubmittedBy($requester));
        $request->resubmit($requester);
        $this->assertSame(PurchaseRequestStatus::FinanceSeniorStaffLbi, $request->status);
        $this->assertSame(2, $request->approval_round);
        $this->assertNull($request->rejection_reason);
        $this->assertNull($request->finance_senior_staff_lbi_signature);
        $this->assertNull($request->accounting_staff_lbi_signature);
        $this->assertNull($request->accounting_supervisor_lbi_signature);
        $this->assertTrue($request->canBeApprovedBy($finance));
        $this->assertFalse($request->canBeApprovedBy($accountingStaff));
        $this->assertDatabaseHas('purchase_request_approval_histories', [
            'purchase_request_id' => $request->id,
            'round' => 1,
            'stage' => SignaturePosition::User->value,
            'action' => 'resubmitted',
            'actor_id' => $requester->id,
        ]);

        // 5. Approvals from start to Director
        $request->approve($finance, $this->signature('finance'));
        $request->approve($accountingStaff, $this->signature('accounting_staff'));
        $request->approve($spv, $this->signature('spv'));
        $this->assertSame(PurchaseRequestStatus::BodDirectorLbi, $request->status);

        // 6. Director approves final
        $this->assertTrue($request->canBeApprovedBy($director));
        $request->approve($director, $this->signature('director'));
        $this->assertSame(PurchaseRequestStatus::Approved, $request->status);
        $this->assertDatabaseHas('purchase_request_approval_histories', [
            'purchase_request_id' => $request->id,
            'round' => 2,
            'stage' => SignaturePosition::BodDirectorLbi->value,
            'action' => 'approved',
            'actor_id' => $director->id,
            'signature' => $this->signature('director'),
        ]);
    }

    public function test_rejection_at_each_approval_stage_returns_to_requester_and_preserves_audit_history(): void
    {
        $requester = $this->userWithEmployee('Pemohon', 'staff', 'sales');
        $approvers = [
            PurchaseRequestStatus::FinanceSeniorStaffLbi->value => [
                'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
                'position' => SignaturePosition::FinanceSeniorStaffLbi,
                'signatures' => [],
            ],
            PurchaseRequestStatus::AccountingStaffLbi->value => [
                'status' => PurchaseRequestStatus::AccountingStaffLbi,
                'position' => SignaturePosition::AccountingStaffLbi,
                'signatures' => ['finance_senior_staff_lbi_signature' => $this->signature('finance')],
            ],
            PurchaseRequestStatus::AccountingSupervisorLbi->value => [
                'status' => PurchaseRequestStatus::AccountingSupervisorLbi,
                'position' => SignaturePosition::AccountingSupervisorLbi,
                'signatures' => [
                    'finance_senior_staff_lbi_signature' => $this->signature('finance'),
                    'accounting_staff_lbi_signature' => $this->signature('accounting'),
                ],
            ],
            PurchaseRequestStatus::BodDirectorLbi->value => [
                'status' => PurchaseRequestStatus::BodDirectorLbi,
                'position' => SignaturePosition::BodDirectorLbi,
                'signatures' => [
                    'finance_senior_staff_lbi_signature' => $this->signature('finance'),
                    'accounting_staff_lbi_signature' => $this->signature('accounting'),
                    'accounting_supervisor_lbi_signature' => $this->signature('accounting_spv'),
                ],
            ],
        ];

        foreach ($approvers as $stage) {
            $approver = $this->userWithPosition($stage['position']);
            $request = $this->createPurchaseRequest([
                'requested_by' => $requester->id,
                'user_signature' => $this->signature('requester'),
                'status' => $stage['status'],
                ...$stage['signatures'],
            ]);

            $request->reject($approver, 'Mohon revisi dan ajukan ulang.');

            $this->assertTrue($request->canBeResubmittedBy($requester));
            $this->assertFalse($request->canBeResubmittedBy($approver));
            $request->resubmit($requester);

            $this->assertSame(PurchaseRequestStatus::FinanceSeniorStaffLbi, $request->status);
            $this->assertSame(2, $request->approval_round);
            $this->assertNull($request->finance_senior_staff_lbi_signature);
            $this->assertNull($request->accounting_staff_lbi_signature);
            $this->assertNull($request->accounting_supervisor_lbi_signature);
            $this->assertNull($request->bod_director_lbi_signature);
            $this->assertDatabaseHas('purchase_request_approval_histories', [
                'purchase_request_id' => $request->id,
                'round' => 1,
                'stage' => $stage['position']->value,
                'action' => 'rejected',
                'actor_id' => $approver->id,
                'comments' => 'Mohon revisi dan ajukan ulang.',
            ]);
        }
    }

    public function test_a_rejected_request_cannot_be_resubmitted_by_an_approver(): void
    {
        $requester = User::factory()->create();
        $finance = $this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi);
        $request = $this->createPurchaseRequest([
            'requested_by' => $requester->id,
            'user_signature' => $this->signature('requester'),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $request->reject($finance, 'Mohon lengkapi dokumen.');

        $this->assertFalse($request->canBeResubmittedBy($finance));

        try {
            $request->resubmit($finance);
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('purchase_requests', [
                'id' => $request->id,
                'status' => PurchaseRequestStatus::Rejected->value,
                'rejection_reason' => 'Mohon lengkapi dokumen.',
            ]);

            return;
        }

        $this->fail('Only the requester may resubmit a rejected request.');
    }

    public function test_an_approver_cannot_skip_the_active_approval_stage(): void
    {
        $request = $this->createPurchaseRequest([
            'user_signature' => $this->signature('requester'),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $accountingStaff = $this->userWithPosition(SignaturePosition::AccountingStaffLbi);

        $this->assertFalse($request->canBeApprovedBy($accountingStaff));

        try {
            $request->approve($accountingStaff, $this->signature('accounting'));
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('purchase_requests', [
                'id' => $request->id,
                'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi->value,
                'finance_senior_staff_lbi_signature' => null,
            ]);
            $this->assertDatabaseCount('purchase_request_approval_histories', 0);

            return;
        }

        $this->fail('An approver from a later stage must not approve the request.');
    }

    public function test_approvers_cannot_modify_requester_fields_and_only_submitter_can_edit_when_rejected(): void
    {
        $requester = $this->userWithEmployee('Pemohon Asli', 'staff', 'sales');
        $finance = $this->userWithPosition(SignaturePosition::FinanceSeniorStaffLbi);

        $request = $this->createPurchaseRequest([
            'requested_by' => $requester->id,
            'title' => 'Judul Asli Pemohon',
            'pay_to' => 'Penerima Asli',
            'user_signature' => $this->signature(),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);

        // When Finance views edit page, submitter fields are disabled:
        $this->actingAs($finance);

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('title')
            ->assertFormFieldDisabled('pay_to')
            ->assertFormFieldDisabled('bank_merchant_name')
            ->assertFormFieldDisabled('account_number')
            ->assertFormFieldDisabled('description')
            ->assertFormFieldEnabled('finance_senior_staff_lbi_signature');

        // When rejected, requester can edit submitter fields:
        $request->reject($finance, 'Tolong perbaiki');

        $this->actingAs($requester);

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertFormFieldEnabled('title')
            ->assertFormFieldEnabled('pay_to')
            ->assertFormFieldEnabled('bank_merchant_name')
            ->assertFormFieldEnabled('account_number')
            ->assertFormFieldEnabled('description');
    }

    public function test_approver_from_different_division_can_sign_without_purchase_tipe_validation_error(): void
    {
        PurchaseRequestType::create([
            'division' => 'it',
            'name' => 'Barang',
            'sort_order' => 1,
        ]);

        PurchaseRequestType::create([
            'division' => 'finance',
            'name' => 'Pengembalian Dana',
            'sort_order' => 1,
        ]);

        $financeUser = $this->userWithEmployee('Selvi Rahmawati', 'senior_staff', 'finance');

        $request = $this->createPurchaseRequest([
            'division' => 'it',
            'purchase_tipe' => 'Barang',
            'pay_to' => 'PT Vendor IT',
            'bank_merchant_name' => 'Bank Mandiri',
            'account_number' => '987654321',
            'user_signature' => $this->signature('requester'),
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);

        $this->actingAs($financeUser);

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'finance_senior_staff_lbi_signature' => $this->signature('finance'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $request->refresh();
        $this->assertEquals(PurchaseRequestStatus::AccountingStaffLbi, $request->status);
        $this->assertNotNull($request->finance_senior_staff_lbi_signature);
    }

    private function userWithPosition(SignaturePosition $position): User
    {
        return User::factory()->create([
            'employee_id' => Employee::factory()->create(match ($position) {
                SignaturePosition::User => ['position' => 'staff', 'division' => 'sales'],
                SignaturePosition::FinanceSeniorStaffLbi => ['position' => 'senior_staff', 'division' => 'finance'],
                SignaturePosition::AccountingStaffLbi => ['position' => 'staff', 'division' => 'accounting'],
                SignaturePosition::AccountingSupervisorLbi => ['position' => 'supervisor', 'division' => 'accounting'],
                SignaturePosition::BodDirectorLbi => ['position' => 'director', 'division' => 'bod'],
            })->id,
        ]);
    }

    private function userWithEmployee(string $name, string $position, string $division): User
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'name' => $name,
            'position' => $position,
            'division' => $division,
        ]);

        return User::factory()->create([
            'employee_id' => $employee->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPurchaseRequest(array $attributes = []): PurchaseRequest
    {
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => User::factory()->create()->id,
            'company' => 'lbi',
            'approval_flow' => 'lbi',
            ...$attributes,
        ]);

        $request->items()->create([
            'item_required_name' => 'MacBook Pro M3',
            'unit_price' => 25000000,
            'quantity' => 1,
            'total_cost' => 25000000,
        ]);

        return $request;
    }

    private function signature(string $value = 'user'): string
    {
        return 'data:image/png;base64,'.base64_encode($value.' signature');
    }
}
