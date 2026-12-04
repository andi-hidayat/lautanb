<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchasePlans\Pages\CreatePurchasePlan;
use App\Models\Employee;
use App\Models\PurchasePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CreatePurchasePlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_create_page_renders_with_the_item_repeater(): void
    {
        $this->travelTo('2026-09-15 10:30:45');
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->assertOk()
            ->assertSee('Add Order Item')
            ->assertSee('Order Type')
            ->assertSee('Purchase Order')
            ->assertSee('Service Order')
            ->assertSeeHtml('value="service_order"')
            ->assertDontSeeHtml('value="sales_order"')
            ->assertSee('PO Number')
            ->assertSee('Date')
            ->assertFormSet(['order_date' => '2026-09-15 10:30:45'])
            ->assertFormFieldReadOnly('order_date')
            ->assertSee('realtimeClock')
            ->assertSee('data.order_date')
            ->assertSee('To')
            ->assertSee('Telp / Fax')
            ->assertSee('Attention')
            ->assertSee('Purpose')
            ->assertSee('Requisition')
            ->assertSee('Quotation No')
            ->assertSee('No. 1')
            ->assertSee('Satuan')
            ->assertSee('Price')
            ->assertSee('Total Price')
            ->assertSee('PPN')
            ->assertSee('PPh')
            ->assertFormComponentDoesNotExist('subtotal_label')
            ->assertFormComponentDoesNotExist('subtotal')
            ->assertFormComponentDoesNotExist('tax_label')
            ->assertFormComponentDoesNotExist('tax_total')
            ->assertFormComponentDoesNotExist('pph_label')
            ->assertFormComponentDoesNotExist('pph_total')
            ->assertFormComponentExists('grand_total')
            ->assertSee('Comment')
            ->assertSee('Lampiran Gambar')
            ->assertSee('Lampiran Dokumen PDF')
            ->assertDontSee('Additional Item Details')
            ->assertDontSee('Additional Plan Details')
            ->assertDontSee('Delivery Terms')
            ->assertDontSee('Payment Terms')
            ->assertDontSee('Additional Specifications')
            ->assertSeeHtml('fi-align-end');
    }

    public function test_service_order_attachment_section_has_no_customer_field(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm(['document_type' => 'service_order'])
            ->assertSee('Lampiran')
            ->assertSee('Lampiran Gambar')
            ->assertSee('Lampiran Dokumen PDF')
            ->assertDontSee('Customer')
            ->assertDontSee('Additional Specifications');
    }

    public function test_an_order_item_stores_image_and_pdf_attachments_separately(): void
    {
        Storage::fake('local');
        $this->travelTo('2026-09-15 10:30:45');
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'purchase_item_name' => 'Pengadaan CCTV Balikpapan',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Kamera CCTV',
                        'unit_price' => 1500000,
                        'quantity' => 1,
                        'image_attachments' => [
                            UploadedFile::fake()->image('kamera-depan.png'),
                            UploadedFile::fake()->image('kamera-belakang.png'),
                        ],
                        'pdf_attachments' => [
                            UploadedFile::fake()->create('spesifikasi.pdf', 100, 'application/pdf'),
                            UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
                        ],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PurchasePlan::query()->with('items')->sole();
        $item = $plan->items->sole();

        $this->assertCount(2, $item->image_attachments);
        $this->assertCount(2, $item->pdf_attachments);

        foreach ($item->image_attachments as $imageAttachment) {
            $this->assertStringEndsWith('.png', $imageAttachment);
            Storage::disk('local')->assertExists($imageAttachment);
        }

        foreach ($item->pdf_attachments as $pdfAttachment) {
            $this->assertStringEndsWith('.pdf', $pdfAttachment);
            Storage::disk('local')->assertExists($pdfAttachment);
        }
    }

    public function test_a_plan_can_be_created_with_its_costed_items(): void
    {
        $this->travelTo('2026-09-15 10:30:45');
        $creator = User::factory()->create();
        $this->actingAs($creator);

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'order_date' => '2000-01-01 00:00:00',
                'purchase_item_name' => 'Pengadaan CCTV Balikpapan',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Kamera CCTV',
                        'unit_price' => 1500000,
                        'quantity' => 2,
                    ],
                    [
                        'item_name' => 'Kabel UTP',
                        'unit_price' => 500000,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PurchasePlan::query()->sole();

        $this->assertSame('Pengadaan CCTV Balikpapan', $plan->purchase_item_name);
        $this->assertSame($creator->id, $plan->created_by);
        $this->assertSame('2026-09-15 10:30:45', $plan->order_date?->format('Y-m-d H:i:s'));
        $this->assertSame('001/PO-LBI/IX/26', $plan->order_number);
        $this->assertSame(4000000.0, (float) $plan->items()->sum('total_cost'));
        $this->assertDatabaseHas('purchase_plan_items', [
            'purchase_plan_id' => $plan->id,
            'item_name' => 'Kamera CCTV',
            'supplier_name' => null,
        ]);
    }

    public function test_a_purchase_order_number_includes_the_creators_profile_division(): void
    {
        $this->travelTo('2026-12-15 10:30:45');
        $employee = Employee::factory()->create([
            'company' => 'lba',
            'division' => 'it',
        ]);
        $this->actingAs(User::factory()->create(['employee_id' => $employee->id]));

        Livewire::test(CreatePurchasePlan::class)
            ->assertFormSet(['order_number' => '001/PO-LBA/IT/XII/26'])
            ->fillForm([
                'purchase_item_name' => 'Pengadaan CCTV Balikpapan',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Kamera CCTV',
                        'unit_price' => 1500000,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('001/PO-LBA/IT/XII/26', PurchasePlan::query()->sole()->order_number);
    }

    public function test_a_purchase_order_continues_after_an_existing_number_with_a_division(): void
    {
        $this->travelTo('2026-12-15 10:30:45');
        PurchasePlan::factory()->create([
            'company' => 'lba',
            'document_type' => 'purchase_order',
            'order_date' => '2026-11-15',
            'order_number' => '058/PO-LBA/IT/XI/26',
        ]);
        $employee = Employee::factory()->create([
            'company' => 'lba',
            'division' => 'it',
        ]);
        $this->actingAs(User::factory()->create(['employee_id' => $employee->id]));

        Livewire::test(CreatePurchasePlan::class)
            ->assertFormSet(['order_number' => '059/PO-LBA/IT/XII/26'])
            ->fillForm([
                'purchase_item_name' => 'Pengadaan CCTV Balikpapan',
                'year' => '2026',
                'items' => [
                    [
                        'item_name' => 'Kamera CCTV',
                        'unit_price' => 1500000,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            ['058/PO-LBA/IT/XI/26', '059/PO-LBA/IT/XII/26'],
            PurchasePlan::query()->orderBy('id')->pluck('order_number')->all(),
        );
    }

    public function test_non_numeric_tax_amount_is_rejected_without_creating_a_plan(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePurchasePlan::class)
            ->fillForm([
                'purchase_item_name' => 'Pengadaan CCTV Balikpapan',
                'year' => '2026',
                'tax_amount' => 'Inventore omnis a do',
                'pph_amount' => 'Inventore omnis a do',
                'items' => [
                    [
                        'item_name' => 'Kamera CCTV',
                        'unit_price' => 1500000,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors([
                'tax_amount' => 'numeric',
                'pph_amount' => 'numeric',
            ]);

        $this->assertDatabaseCount('purchase_plans', 0);
    }
}
