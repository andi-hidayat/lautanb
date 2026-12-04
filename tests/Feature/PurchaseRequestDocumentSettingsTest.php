<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequestDocumentSettings\Pages\CreatePurchaseRequestDocumentSetting;
use App\Filament\Resources\PurchaseRequestDocumentSettings\Pages\ListPurchaseRequestDocumentSettings;
use App\Filament\Resources\PurchaseRequestDocumentSettings\PurchaseRequestDocumentSettingResource;
use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\EditPurchaseRequest;
use App\Models\Employee;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Database\Seeders\PurchaseRequestDocumentSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseRequestDocumentSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_division_uses_its_own_number_and_existing_requests_keep_their_metadata_snapshot(): void
    {
        $this->travelTo('2026-06-15 10:00:00');

        $itUser = $this->userInDivision('it');
        $financeUser = $this->userInDivision('finance');
        $itSetting = $this->configureDivisionDocuments('it');
        $this->configureDivisionDocuments('finance');

        $this->actingAs($itUser);
        $itRequest = $this->createPurchaseRequest($itUser, 'IT request one');

        Livewire::test(EditPurchaseRequest::class, ['record' => $itRequest->getRouteKey()])
            ->fillForm([
                ...$this->purchaseRequestData($itUser, 'IT request one'),
                'requested_by' => $financeUser->id,
                'document_number' => 'FORGED-DOC',
                'revision_number' => '99',
                'issue_date' => '2000-01-01',
                'effective_date' => '2000-01-01',
                'purchase_request_number' => 'FORGED-NUMBER',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $itSetting->update([
            'document_number' => 'FRM-IT-UPDATED',
            'revision_number' => '03',
            'effective_date' => '2026-06-01',
            'number_prefix' => 'CUSTOM/IT',
        ]);

        $this->createPurchaseRequest($itUser, 'IT request two');

        $this->actingAs($financeUser);
        $this->createPurchaseRequest($financeUser, 'Finance request');

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'IT request one',
            'division' => 'it',
            'document_number' => 'FRM-IT',
            'revision_number' => '02',
            'issue_date' => '2026-06-15 00:00:00',
            'effective_date' => '2026-01-01 00:00:00',
            'purchase_request_number' => '001/LBI/IT/VI/26',
        ]);

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'IT request two',
            'division' => 'it',
            'document_number' => 'FRM-IT-UPDATED',
            'revision_number' => '03',
            'issue_date' => '2026-06-15 00:00:00',
            'effective_date' => '2026-06-01 00:00:00',
            'purchase_request_number' => '002/LBI/IT/VI/26',
        ]);

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Finance request',
            'division' => 'finance',
            'document_number' => 'FRM-FINANCE',
            'purchase_request_number' => '001/LBI/FIN/VI/26',
        ]);
    }

    public function test_lba_finance_requests_use_the_lba_document_sequence_and_approval_flow(): void
    {
        $this->travelTo('2026-06-15 10:00:00');
        $user = $this->userInDivision('finance', 'lba');
        $this->configureDivisionDocuments('finance', 'lba');
        $this->actingAs($user);

        $this->createPurchaseRequest($user, 'LBA Finance request');

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'LBA Finance request',
            'company' => 'lba',
            'approval_flow' => 'lba',
            'division' => 'finance',
            'status' => PurchaseRequestStatus::PendingFinanceLba->value,
            'purchase_request_number' => '001/LBA/FIN/VI/26',
        ]);
    }

    public function test_purchase_requests_keep_the_approval_workflow_snapshot_from_their_settings(): void
    {
        $user = $this->userInDivision('finance', 'lba');
        $setting = $this->configureDivisionDocuments('finance', 'lba');
        $approvalSteps = [
            [
                'stage' => 'user',
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            [
                'stage' => 'reviewer',
                'approver_type' => 'name',
                'position' => null,
                'division' => null,
                'signer_name' => 'Custom Reviewer',
            ],
            [
                'stage' => 'finance_senior_lba',
                'approver_type' => 'name',
                'position' => null,
                'division' => null,
                'signer_name' => 'Selvi Rahmawati',
            ],
        ];
        $setting->update(['approval_steps' => $approvalSteps]);
        $this->actingAs($user);

        $request = $this->createPurchaseRequest($user, 'Customized workflow');

        $this->assertSame(PurchaseRequestStatus::PendingReviewer, $request->status);
        $this->assertSame($approvalSteps, $request->approvalSteps());

        $setting->update([
            'approval_steps' => PurchaseRequestDocumentSetting::defaultApprovalStepsFor('lba', 'finance'),
        ]);

        $this->assertSame($approvalSteps, $request->fresh()->approvalSteps());
    }

    public function test_purchase_request_creation_fails_when_the_division_has_no_document_settings(): void
    {
        $user = $this->userInDivision('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm($this->purchaseRequestData($user, 'Missing settings'))
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'Pengaturan dokumen untuk divisi Anda belum tersedia. Hubungi admin.',
            ]);

        $this->assertDatabaseCount('purchase_requests', 0);
    }

    public function test_purchase_request_creation_fails_when_the_creator_has_no_division(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => null,
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm($this->purchaseRequestData($user, 'Missing division'))
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'Akun Anda belum memiliki divisi. Hubungi admin untuk memperbarui data karyawan.',
            ]);

        $this->assertDatabaseCount('purchase_requests', 0);
    }

    public function test_document_settings_are_seeded_for_every_division_with_a_default_approval_route_without_overwriting_existing_settings(): void
    {
        $this->travelTo('2026-11-29 10:00:00');
        $customSetting = $this->configureDivisionDocuments('it');
        $customSetting->update([
            'document_number' => 'CUSTOM-FRM-IT',
            'revision_number' => '09',
            'effective_date' => '2025-02-01',
            'number_prefix' => 'CUSTOM/IT',
            'next_number' => 42,
            'sequence_year' => 2026,
        ]);
        $expectedSettings = collect(['lbi', 'lba'])
            ->flatMap(fn (string $company): array => collect(array_keys(PurchaseRequestDocumentSetting::DIVISIONS))
                ->filter(fn (string $division): bool => PurchaseRequestDocumentSetting::defaultApprovalStepsFor($company, $division) !== [])
                ->map(fn (string $division): string => $company.'|'.$division)
                ->all())
            ->sort()
            ->values()
            ->all();

        $this->seed(PurchaseRequestDocumentSettingSeeder::class);
        $this->seed(PurchaseRequestDocumentSettingSeeder::class);

        $actualSettings = PurchaseRequestDocumentSetting::query()
            ->get(['company', 'division'])
            ->map(fn (PurchaseRequestDocumentSetting $setting): string => $setting->company.'|'.$setting->division)
            ->sort()
            ->values()
            ->all();

        $this->assertSame($expectedSettings, $actualSettings);
        $this->assertDatabaseHas('purchase_request_document_settings', [
            'company' => 'lbi',
            'division' => 'it',
            'document_number' => 'CUSTOM-FRM-IT',
            'revision_number' => '09',
            'effective_date' => '2025-02-01',
            'number_prefix' => 'CUSTOM/IT',
            'next_number' => 42,
            'sequence_year' => 2026,
        ]);
        $this->assertDatabaseHas('purchase_request_document_settings', [
            'company' => 'lba',
            'division' => 'operational',
            'document_number' => 'FRM-OPERATIONAL',
            'revision_number' => '02',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBA/OPERATIONAL',
            'next_number' => 1,
        ]);
    }

    public function test_only_staff_can_manage_document_settings(): void
    {
        $regularUser = $this->userInDivision('it');
        $this->actingAs($regularUser);

        $this->assertFalse(PurchaseRequestDocumentSettingResource::canViewAny());
        $this->assertFalse(PurchaseRequestDocumentSettingResource::canCreate());
        Livewire::test(ListPurchaseRequestDocumentSettings::class)
            ->assertForbidden();

        $adminEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'role' => 'admin',
            'division' => 'it',
        ]);
        $admin = User::factory()->create([
            'employee_id' => $adminEmployee->id,
        ]);
        $this->actingAs($admin);

        $this->assertTrue(PurchaseRequestDocumentSettingResource::canViewAny());
        $this->assertTrue(PurchaseRequestDocumentSettingResource::canCreate());
        Livewire::test(ListPurchaseRequestDocumentSettings::class)
            ->assertOk();
    }

    public function test_admin_can_create_a_division_document_setting(): void
    {
        $adminEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'role' => 'admin',
            'division' => 'it',
        ]);
        $this->actingAs(User::factory()->create([
            'employee_id' => $adminEmployee->id,
        ]));
        $approvalSteps = [
            [
                'stage' => 'user',
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            [
                'stage' => 'reviewer',
                'approver_type' => 'name',
                'position' => null,
                'division' => null,
                'signer_name' => 'Custom Reviewer',
            ],
        ];

        Livewire::test(CreatePurchaseRequestDocumentSetting::class)
            ->fillForm([
                'division' => 'it',
                'document_number' => 'FRM-IT',
                'revision_number' => '01',
                'effective_date' => '2026-01-01',
                'number_prefix' => 'PR/IT',
                'service_order_next_number' => 4,
                'approval_steps' => $approvalSteps,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $setting = PurchaseRequestDocumentSetting::query()
            ->where('company', 'lbi')
            ->where('division', 'it')
            ->firstOrFail();

        $this->assertSame($approvalSteps, $setting->approvalSteps());
        $this->assertDatabaseHas('purchase_request_document_settings', [
            'division' => 'it',
            'document_number' => 'FRM-IT',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/IT',
            'next_number' => 1,
            'service_order_next_number' => 4,
        ]);

        Livewire::test(CreatePurchaseRequestDocumentSetting::class)
            ->fillForm([
                'division' => 'finance',
                'document_number' => 'FRM-FINANCE',
                'revision_number' => '01',
                'effective_date' => '2026-01-01',
                'number_prefix' => 'PR/IT',
            ])
            ->call('create')
            ->assertHasFormErrors(['number_prefix']);

        $this->assertDatabaseCount('purchase_request_document_settings', 1);
    }

    public function test_document_setting_saves_the_configured_next_service_order_number(): void
    {
        $adminEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'role' => 'admin',
            'division' => 'it',
        ]);
        $this->actingAs(User::factory()->create([
            'employee_id' => $adminEmployee->id,
        ]));

        Livewire::test(CreatePurchaseRequestDocumentSetting::class)
            ->assertFormFieldExists('service_order_next_number')
            ->fillForm([
                'division' => 'it',
                'document_number' => 'FRM-IT',
                'revision_number' => '01',
                'effective_date' => '2026-01-01',
                'number_prefix' => 'PR/IT',
                'service_order_next_number' => 4,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_request_document_settings', [
            'company' => 'lbi',
            'division' => 'it',
            'service_order_next_number' => 4,
        ]);
    }

    public function test_admin_cannot_save_a_workflow_that_does_not_start_with_the_requester(): void
    {
        $adminEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'role' => 'admin',
            'division' => 'it',
        ]);
        $this->actingAs(User::factory()->create([
            'employee_id' => $adminEmployee->id,
        ]));

        Livewire::test(CreatePurchaseRequestDocumentSetting::class)
            ->fillForm([
                'division' => 'it',
                'document_number' => 'FRM-IT',
                'revision_number' => '01',
                'effective_date' => '2026-01-01',
                'number_prefix' => 'PR/IT',
                'approval_steps' => [
                    [
                        'stage' => 'reviewer',
                        'approver_type' => 'name',
                        'position' => null,
                        'division' => null,
                        'signer_name' => 'Custom Reviewer',
                    ],
                    [
                        'stage' => 'finance',
                        'approver_type' => 'name',
                        'position' => null,
                        'division' => null,
                        'signer_name' => 'Custom Finance',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors([
                'approval_steps' => 'Pengaturan alur persetujuan belum valid. Hubungi admin.',
            ]);

        $this->assertDatabaseCount('purchase_request_document_settings', 0);
    }

    private function userInDivision(string $division, string $company = 'lbi'): User
    {
        $employee = Employee::factory()->create([
            'company' => $company,
            'division' => $division,
        ]);

        return User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_'.$company => true,
            'can_sign_pr_'.$company => true,
        ]);
    }

    private function configureDivisionDocuments(string $division, string $company = 'lbi'): PurchaseRequestDocumentSetting
    {
        return PurchaseRequestDocumentSetting::create([
            'company' => $company,
            'division' => $division,
            'document_number' => 'FRM-'.strtoupper($division),
            'revision_number' => '02',
            'effective_date' => '2026-01-01',
            'number_prefix' => ($company === 'lba' ? 'PR/LBA/' : 'PR/').strtoupper($division),
        ]);
    }

    private function createPurchaseRequest(User $user, string $title): PurchaseRequest
    {
        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm($this->purchaseRequestData($user, $title))
            ->call('create')
            ->assertHasNoFormErrors();

        return PurchaseRequest::query()->where('title', $title)->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function purchaseRequestData(User $user, string $title): array
    {
        return [
            'title' => $title,
            'requested_by' => $user->id,
            'pay_to' => 'PT Contoh',
            'bank_merchant_name' => 'BCA',
            'account_number' => '123456789',
            'items' => [
                [
                    'item_required_name' => 'Laptop',
                    'unit_price' => 10000000,
                    'quantity' => 1,
                    'total_cost' => 10000000,
                ],
            ],
        ];
    }
}
