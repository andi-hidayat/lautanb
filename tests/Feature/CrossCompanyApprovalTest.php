<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Models\Employee;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use App\Services\Approval\ApprovalStepResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossCompanyApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_lbi_hr_user_with_lba_signing_permission_can_approve_lba_hr_step(): void
    {
        // 1. Employee structurally at LBI
        $hrEmployee = Employee::factory()->create([
            'name' => 'Muhammad Ismail Sholeh',
            'company' => 'lbi',
            'position' => 'supervisor',
            'division' => 'hr',
            'additional_companies' => ['lba'],
        ]);
        $hrUser = User::factory()->create([
            'employee_id' => $hrEmployee->id,
            'can_sign_pr_lbi' => true,
            'can_sign_pr_lba' => true,
        ]);

        // 2. Requester in LBA
        $requester = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'company' => 'lba',
                'division' => 'operational',
            ])->id,
            'can_create_pr_lba' => true,
        ]);

        // 3. Document setting for LBA with an HR approval step
        $steps = [
            [
                'stage' => SignaturePosition::User->value,
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'company' => null,
                'signer_name' => null,
            ],
            [
                'stage' => SignaturePosition::HrLba->value,
                'approver_type' => 'division',
                'position' => null,
                'division' => 'hr',
                'company' => 'lba',
                'signer_name' => null,
            ],
        ];

        PurchaseRequestDocumentSetting::create([
            'company' => 'lba',
            'division' => 'operational',
            'document_number' => 'FRM-LBA-OPS',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBA/OPS',
            'approval_steps' => $steps,
        ]);

        // Step matches user check
        $hrStep = $steps[1];
        $this->assertTrue(ApprovalStepResolver::stepMatchesUser($hrStep, $hrUser, 'lba'));

        // Signer name resolves to Sholeh even though he is structurally LBI
        $this->assertSame('Muhammad Ismail Sholeh', ApprovalStepResolver::signerNameForStep($hrStep, 'lba'));

        // Create LBA Purchase Request waiting at HrLba
        $request = PurchaseRequest::create([
            'requested_by' => $requester->id,
            'company' => 'lba',
            'approval_flow' => 'lba',
            'division' => 'operational',
            'title' => 'Kebutuhan Kru Kapal',
            'document_number' => 'FRM-LBA-OPS',
            'revision_number' => '01',
            'issue_date' => today(),
            'effective_date' => today(),
            'purchase_request_number' => 'PR/LBA/OPS/2026/0001',
            'status' => PurchaseRequestStatus::HrLba,
            'approval_steps' => $steps,
            'user_signature' => 'data:image/png;base64,ZmFrZQ==',
        ]);

        // Sholeh can approve the LBA purchase request
        $this->assertTrue($request->canBeApprovedBy($hrUser));

        // Approving succeeds
        $request->approve($hrUser, 'data:image/png;base64,ZmFrZQ==');
        $this->assertNotNull($request->fresh()->hr_lba_signature);
    }

    public function test_lbi_hr_user_without_lba_signing_permission_cannot_approve_lba(): void
    {
        $hrEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'position' => 'supervisor',
            'division' => 'hr',
        ]);
        $hrUser = User::factory()->create([
            'employee_id' => $hrEmployee->id,
            'can_sign_pr_lbi' => true,
            'can_sign_pr_lba' => false,
        ]);

        $hrStep = [
            'stage' => SignaturePosition::HrLba->value,
            'approver_type' => 'division',
            'position' => null,
            'division' => 'hr',
            'company' => 'lba',
            'signer_name' => null,
        ];

        // stepMatchesUser is false because user lacks company belonging / sign permission for LBA
        $this->assertFalse(ApprovalStepResolver::stepMatchesUser($hrStep, $hrUser, 'lba'));
    }
}
