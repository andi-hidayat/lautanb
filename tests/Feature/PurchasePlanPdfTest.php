<?php

namespace Tests\Feature;

use App\Actions\PurchasePlans\RenderPurchasePlanPdf;
use App\Filament\Resources\PurchasePlans\Pages\ViewPurchasePlan;
use App\Models\Employee;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchasePlanPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authorized_user_can_download_a_purchase_plan_pdf(): void
    {
        $employee = Employee::factory()->create(['company' => 'lba']);
        $user = User::factory()->create(['employee_id' => $employee->id]);
        $purchasePlan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Kamera CCTV',
                'unit_price' => 5000,
                'quantity' => 2,
                'total_cost' => 10000,
            ]), 'items')
            ->create([
                'company' => 'lba',
                'document_type' => 'purchase_order',
                'order_number' => '001/PO-LBA/IT/XII/26',
            ]);
        $this->actingAs($user);
        $this->mock(RenderPurchasePlanPdf::class)
            ->shouldReceive('handle')
            ->once()
            ->withArgs(fn (PurchasePlan $plan): bool => $plan->is($purchasePlan))
            ->andReturn('%PDF-test');

        Livewire::test(ViewPurchasePlan::class, ['record' => $purchasePlan->getRouteKey()])
            ->assertActionVisible('downloadPdf');

        $response = $this->get(route('purchase-plans.pdf', $purchasePlan));

        $response
            ->assertOk()
            ->assertDownload('001-po-lba-it-xii-26.pdf')
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_a_user_cannot_download_a_purchase_plan_from_another_company(): void
    {
        $employee = Employee::factory()->create(['company' => 'lbi']);
        $user = User::factory()->create(['employee_id' => $employee->id]);
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lba']);
        $this->actingAs($user);

        $this->get(route('purchase-plans.pdf', $purchasePlan))
            ->assertNotFound();
    }

    public function test_downloading_a_purchase_plan_pdf_requires_authentication(): void
    {
        $purchasePlan = PurchasePlan::factory()->create();

        $this->get(route('purchase-plans.pdf', $purchasePlan))
            ->assertRedirect(route('filament.dashboard.auth.login'));
    }
}
