<?php

namespace Tests\Feature;

use App\Actions\PurchaseRequests\IssuePurchaseRequestDocument;
use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use App\Services\Approval\ApprovalStepResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiDivisionPurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_dual_role_hr_ga_can_switch_division_in_create_form(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'hr',
            'additional_divisions' => ['ga'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => true,
        ]);

        $this->configureDivision('lbi', 'hr');
        $this->configureDivision('lbi', 'ga');

        $this->actingAs($user);

        // When opened, defaults to HR
        $component = Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertFormFieldExists('division')
            ->assertFormSet([
                'division' => 'hr',
                'purchase_request_number' => '001/LBI/HR/IX/26',
            ]);

        // When user switches to GA
        $component->set('data.division', 'ga')
            ->assertFormSet([
                'division' => 'ga',
                'purchase_request_number' => '001/LBI/GA/IX/26',
            ]);
    }

    public function test_user_can_submit_pr_with_switched_division_end_to_end(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'hr',
            'additional_divisions' => ['ga'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => true,
        ]);

        $this->configureDivision('lbi', 'hr');
        $this->configureDivision('lbi', 'ga');

        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->set('data.division', 'ga')
            ->fillForm([
                'title' => 'Permintaan Meja Kerja GA',
                'needed_at' => '2026-11-01',
                'pay_to' => 'PT Suplai Kantor',
                'bank_merchant_name' => 'BCA',
                'account_number' => '1234567890',
                'items' => [
                    [
                        'item_required_name' => 'Meja Kerja',
                        'quantity' => 2,
                        'unit_price' => 500000,
                        'total_cost' => 1000000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Permintaan Meja Kerja GA',
            'company' => 'lbi',
            'division' => 'ga',
            'purchase_request_number' => '001/LBI/GA/IX/26',
        ]);
    }

    public function test_dual_role_user_creates_pr_with_separate_number_sequences(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'hr',
            'additional_divisions' => ['ga'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => true,
        ]);

        $this->configureDivision('lbi', 'hr');
        $this->configureDivision('lbi', 'ga');

        $issuer = app(IssuePurchaseRequestDocument::class);

        // Issue PR as HR
        $docHr1 = $issuer->forCreator($user, 'lbi', 'hr');
        $this->assertSame('001/LBI/HR/IX/26', $docHr1['purchase_request_number']);
        $this->assertSame('hr', $docHr1['division']);

        // Issue PR as GA
        $docGa1 = $issuer->forCreator($user, 'lbi', 'ga');
        $this->assertSame('001/LBI/GA/IX/26', $docGa1['purchase_request_number']);
        $this->assertSame('ga', $docGa1['division']);

        // Issue second PR as HR -> sequence increments independently
        $docHr2 = $issuer->forCreator($user, 'lbi', 'hr');
        $this->assertSame('002/LBI/HR/IX/26', $docHr2['purchase_request_number']);
        $this->assertSame('hr', $docHr2['division']);
    }

    public function test_operational_crewing_dual_role_uses_respective_approval_routes(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lba',
            'division' => 'operational',
            'additional_divisions' => ['crewing'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lba' => true,
        ]);

        $this->configureDivision('lba', 'operational');
        $this->configureDivision('lba', 'crewing');

        $issuer = app(IssuePurchaseRequestDocument::class);

        // Operational route
        $docOps = $issuer->forCreator($user, 'lba', 'operational');
        $this->assertSame('operational', $docOps['division']);

        // Crewing route
        $docCrw = $issuer->forCreator($user, 'lba', 'crewing');
        $this->assertSame('crewing', $docCrw['division']);
        // Crewing route has HR supervisor in LBA
        $stages = array_column($docCrw['approval_steps'], 'stage');
        $this->assertContains('hr.supervisor.lbi', $stages);
    }

    public function test_user_cannot_issue_pr_for_unauthorized_division(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'hr',
            'additional_divisions' => ['ga'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => true,
        ]);

        $this->configureDivision('lbi', 'finance');

        $this->expectException(AuthorizationException::class);

        app(IssuePurchaseRequestDocument::class)->forCreator($user, 'lbi', 'finance');
    }

    public function test_approval_step_resolver_matches_user_with_additional_divisions(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'position' => 'supervisor',
            'division' => 'hr',
            'additional_divisions' => ['ga'],
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'can_sign_pr_lbi' => true,
        ]);

        // Step requiring position supervisor in division 'ga'
        $stepGa = [
            'stage' => 'ga.supervisor.lbi',
            'approver_type' => 'position',
            'position' => 'supervisor',
            'division' => 'ga',
            'company' => 'lbi',
        ];

        $this->assertTrue(ApprovalStepResolver::stepMatchesUser($stepGa, $user, 'lbi'));

        // Step requiring position supervisor in division 'finance'
        $stepFin = [
            'stage' => 'finance.supervisor.lbi',
            'approver_type' => 'position',
            'position' => 'supervisor',
            'division' => 'finance',
            'company' => 'lbi',
        ];

        $this->assertFalse(ApprovalStepResolver::stepMatchesUser($stepFin, $user, 'lbi'));
    }

    private function configureDivision(string $company, string $division): void
    {
        PurchaseRequestDocumentSetting::create([
            'company' => $company,
            'division' => $division,
            'document_number' => 'FRM-'.strtoupper($company).'-'.strtoupper($division),
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/'.strtoupper($company).'/'.strtoupper($division),
        ]);
    }
}
