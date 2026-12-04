<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchasePlans\Pages\CreatePurchasePlan;
use App\Filament\Resources\PurchasePlans\Pages\ListPurchasePlans;
use App\Filament\Resources\PurchasePlans\Pages\ViewPurchasePlan;
use App\Filament\Resources\PurchasePlans\PurchasePlanResource;
use App\Models\Employee;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchasePlanResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_navigation_label_is_order_plan(): void
    {
        $this->assertSame('Order Plan', PurchasePlanResource::getNavigationLabel());
    }

    public function test_the_list_page_renders_the_plan_columns_and_records(): void
    {
        $creatorEmployee = Employee::factory()->create(['name' => 'Dewi Pembuat']);
        $creator = User::factory()->create(['employee_id' => $creatorEmployee->id]);
        $plan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory(), 'items')
            ->create([
                'created_by' => $creator->id,
                'purchase_item_name' => 'Pengadaan Alat Tulis',
            ]);

        $this->actingAs(User::factory()->create());

        Livewire::test(ListPurchasePlans::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$plan])
            ->assertCanRenderTableColumn('purchase_item_name')
            ->assertCanRenderTableColumn('createdBy.employee.name')
            ->assertSee('Dewi Pembuat')
            ->assertCanRenderTableColumn('year')
            ->assertCanRenderTableColumn('items_count');
    }

    public function test_the_create_form_restores_its_draft_after_refresh(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->set('data.purchase_item_name', 'Draft pengadaan laptop')
            ->call('saveCreateFormDraft');

        Livewire::test(CreatePurchasePlan::class)
            ->assertSet('data.purchase_item_name', 'Draft pengadaan laptop');
    }

    public function test_a_president_director_sees_plans_for_all_companies(): void
    {
        $lbiPlan = PurchasePlan::factory()->create([
            'company' => 'lbi',
            'purchase_item_name' => 'Order LBI',
        ]);
        $lbaPlan = PurchasePlan::factory()->create([
            'company' => 'lba',
            'purchase_item_name' => 'Order LBA',
        ]);
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'position' => 'president_director',
        ]);
        $presidentDirector = User::factory()->create([
            'employee_id' => $employee->id,
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => false,
            'can_sign_pr_lbi' => false,
            'can_sign_pr_lba' => false,
        ]);
        $this->actingAs($presidentDirector);

        $this->assertTrue(PurchasePlanResource::canViewAny());

        Livewire::test(ListPurchasePlans::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$lbiPlan, $lbaPlan]);
    }

    public function test_the_form_shows_the_total_required_cost_of_all_items(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'tax_amount' => 1100,
                'pph_amount' => 500,
                'items' => [
                    [
                        'item_name' => 'Pulpen',
                        'unit_price' => 5000,
                        'quantity' => 10,
                    ],
                    [
                        'item_name' => 'Kertas A4',
                        'unit_price' => 45000,
                        'quantity' => 4,
                    ],
                ],
            ])
            ->assertOk()
            ->assertSee('Rp 230.000')
            ->assertSee('Rp 1.100')
            ->assertSee('Rp 500')
            ->assertSee('Rp 231.600');
    }

    public function test_the_order_type_switch_updates_the_document_and_recipient_labels(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $user = User::factory()->create([
            'employee_id' => Employee::factory()->create(['division' => 'it'])->id,
        ]);
        $this->configureServiceOrderSetting('lbi', 'it');
        $this->actingAs($user);

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'document_type' => 'service_order',
                'order_date' => '2026-09-15',
            ])
            ->assertFormSet([
                'division' => 'it',
                'order_number' => '001/SO-LBI/IT/IX/26',
            ])
            ->assertSee('Division')
            ->assertSee('SO Number')
            ->assertSee('Date')
            ->assertSee('To');
    }

    public function test_a_service_order_saves_its_document_details_and_renders_the_order_sheet(): void
    {
        $this->travelTo('2026-12-01 10:30:45');
        $user = User::factory()->create([
            'employee_id' => Employee::factory()->create(['division' => 'it'])->id,
        ]);
        $this->configureServiceOrderSetting('lbi', 'it');
        $this->actingAs($user);

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'document_type' => 'service_order',
                'division' => 'it',
                'order_date' => '2000-01-01 00:00:00',
                'recipient_name' => 'PT Contoh Customer',
                'recipient_address' => 'Jl. Contoh No. 10',
                'recipient_phone' => '08123456789',
                'attention' => 'Ibu Sari',
                'requisition_number' => 'REQ-001',
                'quotation_number' => 'QUO-001',
                'special_comments' => 'Kirim sebelum akhir bulan.',
                'tax_amount' => 1100,
                'pph_amount' => 500,
                'purchase_item_name' => 'Project Contoh',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Knife 8 Inch + Cutting Board - Red',
                        'supplier_name' => 'PT Contoh Customer',
                        'unit_price' => 5000,
                        'quantity' => 2,
                        'unit' => 'Set',
                        'total_cost' => 10000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PurchasePlan::query()->with('items')->sole();

        $this->assertDatabaseHas('purchase_plans', [
            'id' => $plan->id,
            'document_type' => 'service_order',
            'order_number' => '001/SO-LBI/IT/XII/26',
            'order_date' => '2026-12-01 10:30:45',
            'recipient_name' => 'PT Contoh Customer',
            'recipient_phone' => '08123456789',
            'requisition_number' => 'REQ-001',
            'quotation_number' => 'QUO-001',
            'special_comments' => 'Kirim sebelum akhir bulan.',
            'tax_amount' => 1100,
            'pph_amount' => 500,
        ]);

        $this->assertSame('2026-12-01', $plan->order_date?->toDateString());

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Service Order')
            ->assertSee('001/SO-LBI/IT/XII/26')
            ->assertSee('Order Items')
            ->assertSee('PT Contoh Customer')
            ->assertSee('Knife 8 Inch + Cutting Board - Red')
            ->assertSee('01-12-2026 10:30:45')
            ->assertSee('PPN (IDR)')
            ->assertSee('PPh (IDR)')
            ->assertSee('1.100')
            ->assertSee('500')
            ->assertSee('11.600');
    }

    public function test_order_numbers_increment_per_series_and_reset_for_each_year(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->configureServiceOrderSetting('lbi', 'it');
        $this->configureServiceOrderSetting('lba', 'it', 2);
        $this->configureServiceOrderSetting('lbi', 'finance', 4);

        $septemberPurchaseOrder = $this->createOrder('purchase_order', 'lbi', '2026-09-15');
        $octoberPurchaseOrder = $this->createOrder('purchase_order', 'lbi', '2026-10-15');
        $lbaPurchaseOrder = $this->createOrder('purchase_order', 'lba', '2026-10-15');
        $lbiServiceOrder = $this->createOrder('service_order', 'lbi', '2026-10-15');
        $lbaServiceOrder = $this->createOrder('service_order', 'lba', '2026-10-15');
        $financeServiceOrder = $this->createOrder('service_order', 'lbi', '2026-10-15', 'finance');
        PurchaseRequestDocumentSetting::query()
            ->where('company', 'lbi')
            ->where('division', 'it')
            ->update(['service_order_next_number' => 1]);
        $nextLbiServiceOrder = $this->createOrder('service_order', 'lbi', '2026-11-15');
        $nextYearLbiServiceOrder = $this->createOrder('service_order', 'lbi', '2027-01-15');
        $nextYearPurchaseOrder = $this->createOrder('purchase_order', 'lbi', '2027-01-15');

        $this->assertSame([
            '001/PO-LBI/IX/26',
            '002/PO-LBI/X/26',
            '001/PO-LBA/X/26',
            '001/SO-LBI/IT/X/26',
            '002/SO-LBA/IT/X/26',
            '004/SO-LBI/FIN/X/26',
            '002/SO-LBI/IT/XI/26',
            '001/SO-LBI/IT/I/27',
            '001/PO-LBI/I/27',
        ], [
            $septemberPurchaseOrder->order_number,
            $octoberPurchaseOrder->order_number,
            $lbaPurchaseOrder->order_number,
            $lbiServiceOrder->order_number,
            $lbaServiceOrder->order_number,
            $financeServiceOrder->order_number,
            $nextLbiServiceOrder->order_number,
            $nextYearLbiServiceOrder->order_number,
            $nextYearPurchaseOrder->order_number,
        ]);
    }

    public function test_a_user_cannot_create_a_service_order_for_another_division(): void
    {
        $itEmployee = Employee::factory()->create(['division' => 'it']);
        $this->actingAs(User::factory()->create(['employee_id' => $itEmployee->id]));
        $this->configureServiceOrderSetting('lbi', 'finance');

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'document_type' => 'service_order',
                'division' => 'finance',
                'purchase_item_name' => 'Order Number Test',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Test Item',
                        'unit_price' => 1000,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['division']);

        $this->assertDatabaseCount('purchase_plans', 0);
    }

    public function test_new_order_continues_after_existing_matching_order_numbers(): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        PurchasePlan::factory()->create([
            'company' => 'lbi',
            'document_type' => 'purchase_order',
            'order_date' => '2026-09-25',
            'order_number' => '058/PO-LBI/IX/26',
        ]);

        $this->actingAs(User::factory()->admin()->create());

        $nextPurchaseOrder = $this->createOrder('purchase_order', 'lbi', '2026-10-15');

        $this->assertSame('059/PO-LBI/X/26', $nextPurchaseOrder->order_number);
    }

    public function test_it_creates_a_plan_together_with_its_items(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'purchase_item_name' => 'Pengadaan Alat Tulis',
                'year' => '2026',
                'purpose' => 'Menunjang operasional harian.',
                'items' => [
                    [
                        'item_name' => 'Pulpen',
                        'supplier_name' => 'PT Contoh',
                        'unit_price' => 5000,
                        'quantity' => 10,
                        'total_cost' => 50000,
                    ],
                    [
                        'item_name' => 'Kertas A4',
                        'supplier_name' => 'PT Kertas',
                        'unit_price' => 45000,
                        'quantity' => 4,
                        'total_cost' => 180000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PurchasePlan::query()
            ->with('items')
            ->where('purchase_item_name', 'Pengadaan Alat Tulis')
            ->firstOrFail();

        $this->assertSame('2026', $plan->year);
        $this->assertCount(2, $plan->items);
        $this->assertEqualsCanonicalizing(
            ['Pulpen', 'Kertas A4'],
            $plan->items->pluck('item_name')->all(),
        );

        $this->assertDatabaseHas('purchase_plan_items', [
            'purchase_plan_id' => $plan->id,
            'item_name' => 'Pulpen',
            'supplier_name' => null,
            'unit_price' => 5000,
            'quantity' => 10,
            'total_cost' => 50000,
            'spesification' => null,
        ]);
    }

    public function test_the_view_page_renders_all_item_details_in_the_items_table(): void
    {
        $plan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Pulpen',
                'supplier_name' => 'PT Contoh',
                'unit_price' => 5000,
                'quantity' => 10,
                'total_cost' => 50000,
                'spesification' => 'Warna hitam, ukuran 0.5 mm',
                'attachment' => 'purchase-plan-item-attachments/1/pulpen.jpg',
            ]), 'items')
            ->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Pulpen')
            ->assertSee('Satuan')
            ->assertSee('Price')
            ->assertSee('Total Price')
            ->assertSee('Comment')
            ->assertDontSee('Purchase Plan Details')
            ->assertDontSee('Supplier / Customer');
    }

    public function test_the_view_page_renders_purpose_as_html_and_omits_removed_plan_details(): void
    {
        $plan = PurchasePlan::factory()->create([
            'description' => 'Legacy description',
            'purpose' => '<p>untuk kegiatan controlling</p>',
            'delivery_terms' => 'Legacy delivery terms',
            'payment_terms' => 'Legacy payment terms',
        ]);

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertOk()
            ->assertSee('untuk kegiatan controlling')
            ->assertDontSee('Legacy description')
            ->assertDontSee('Legacy delivery terms')
            ->assertDontSee('Legacy payment terms')
            ->assertDontSee('&lt;p&gt;', escape: false);
    }

    public function test_the_view_page_shows_order_totals_without_legacy_plan_details(): void
    {
        $plan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Pulpen',
                'unit_price' => 5000,
                'quantity' => 10,
                'total_cost' => 50000,
            ]), 'items')
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Kertas A4',
                'unit_price' => 45000,
                'quantity' => 4,
                'total_cost' => 180000,
            ]), 'items')
            ->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewPurchasePlan::class, ['record' => $plan->getRouteKey()])
            ->assertSee('Jumlah (IDR)')
            ->assertSee('Total Price (IDR)')
            ->assertSee('230.000')
            ->assertDontSee('Total Required Cost')
            ->assertDontSee('Purchase Plan Details');
    }

    private function createOrder(
        string $documentType,
        string $company,
        string $orderDate,
        string $division = 'it',
    ): PurchasePlan {
        if ($documentType === 'service_order') {
            $this->configureServiceOrderSetting($company, $division);
        }

        $this->travelTo($orderDate.' 10:00:00');

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'document_type' => $documentType,
                'company' => $company,
                'order_date' => $orderDate,
                'purchase_item_name' => 'Order Number Test',
                'year' => substr($orderDate, 0, 4),
                ...($documentType === 'service_order' ? ['division' => $division] : []),
                'items' => [
                    [
                        'item_name' => 'Test Item',
                        'supplier_name' => 'PT Test',
                        'unit_price' => 1000,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        return PurchasePlan::query()->latest('id')->firstOrFail();
    }

    private function configureServiceOrderSetting(
        string $company,
        string $division,
        int $nextNumber = 1,
    ): PurchaseRequestDocumentSetting {
        return PurchaseRequestDocumentSetting::query()->firstOrCreate(
            [
                'company' => $company,
                'division' => $division,
            ],
            [
                'document_number' => 'FRM-'.strtoupper($division),
                'revision_number' => '02',
                'effective_date' => '2026-01-01',
                'number_prefix' => 'PR/'.$company.'/'.strtoupper($division),
                'service_order_next_number' => $nextNumber,
            ],
        );
    }
}
