<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiCompanyPurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_lba_and_lbi_access_sees_company_switcher_and_can_toggle(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $employee = Employee::factory()->create([
            'name' => 'Muhammad Ismail Sholeh',
            'email' => 'sholeh@gmail.com',
            'company' => 'lbi',
            'division' => 'hr',
            'additional_companies' => ['lba'],
            'additional_divisions' => ['ga'],
        ]);

        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'email' => 'sholeh@gmail.com',
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => true,
        ]);

        $this->configureDivision('lbi', 'hr', 'PR/LBI/HR');
        $this->configureDivision('lba', 'hr', 'PR/LBA/HR');

        $this->actingAs($user);

        // Form renders with both company options and division options
        $component = Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertFormFieldExists('company')
            ->assertFormFieldExists('division')
            ->assertFormSet([
                'company' => 'lbi',
                'division' => 'hr',
                'purchase_request_number' => '001/LBI/HR/IX/26',
            ])
            ->assertSee('PT LAUTAN BERKAH')
            ->assertSee('INTERNASIONAL');

        // Toggle to LBA
        $component->set('data.company', 'lba')
            ->assertFormSet([
                'company' => 'lba',
                'division' => 'hr',
                'purchase_request_number' => '001/LBA/HR/IX/26',
            ])
            ->assertSee('AMANAH');

        // Toggle back to LBI
        $component->set('data.company', 'lbi')
            ->assertFormSet([
                'company' => 'lbi',
                'division' => 'hr',
                'purchase_request_number' => '001/LBI/HR/IX/26',
            ])
            ->assertSee('INTERNASIONAL');
    }

    public function test_user_can_submit_pr_for_lba_end_to_end(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $employee = Employee::factory()->create([
            'name' => 'Muhammad Ismail Sholeh',
            'email' => 'sholeh@gmail.com',
            'company' => 'lbi',
            'division' => 'hr',
            'additional_companies' => ['lba'],
        ]);

        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'email' => 'sholeh@gmail.com',
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => true,
        ]);

        $this->configureDivision('lbi', 'hr', 'PR/LBI/HR');
        $this->configureDivision('lba', 'hr', 'PR/LBA/HR');

        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->set('data.company', 'lba')
            ->fillForm([
                'title' => 'Permintaan HR LBA',
                'needed_at' => '2026-11-01',
                'pay_to' => 'PT Contoh Vendor',
                'bank_merchant_name' => 'BCA',
                'account_number' => '1234567890',
                'items' => [
                    [
                        'item_required_name' => 'Seragam Karyawan LBA',
                        'quantity' => 10,
                        'unit_price' => 150000,
                        'total_cost' => 1500000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Permintaan HR LBA',
            'company' => 'lba',
            'approval_flow' => 'lba',
            'division' => 'hr',
            'purchase_request_number' => '001/LBA/HR/IX/26',
        ]);
    }

    private function configureDivision(string $company, string $division, string $prefix): PurchaseRequestDocumentSetting
    {
        return PurchaseRequestDocumentSetting::create([
            'company' => $company,
            'division' => $division,
            'document_number' => 'FRM-'.strtoupper($company).'-'.strtoupper($division),
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => $prefix,
        ]);
    }
}
