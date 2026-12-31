<?php

namespace Tests\Feature;

use App\Filament\Resources\CommercialBidTabulations\Pages\CreateCommercialBidTabulation;
use App\Filament\Resources\CommercialBidTabulations\Pages\EditCommercialBidTabulation;
use App\Filament\Resources\CommercialBidTabulations\Pages\ViewCommercialBidTabulation;
use App\Models\CommercialBidTabulation;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CommercialBidTabulationResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_create_form_starts_with_one_item_and_two_suppliers(): void
    {
        $this->actingAs(User::factory()->create());

        $commercialBidTabulationForm = Livewire::test(CreateCommercialBidTabulation::class);
        $items = $commercialBidTabulationForm->get('data.items');

        $this->assertCount(2, $commercialBidTabulationForm->get('data.suppliers'));
        $this->assertCount(1, $items);
        $this->assertSame([0, 1], array_keys($items[array_key_first($items)]['quotes']));
    }

    public function test_a_specification_name_is_copied_to_the_same_row_for_each_product(): void
    {
        $this->actingAs(User::factory()->create());

        $commercialBidTabulationForm = Livewire::test(CreateCommercialBidTabulation::class)
            ->fillForm([
                'products' => [
                    [
                        'product_name' => 'Product A',
                        'specifications' => [
                            ['name' => '', 'value' => '100'],
                            ['name' => 'Old second row', 'value' => 'A'],
                        ],
                    ],
                    [
                        'product_name' => 'Product B',
                        'specifications' => [
                            ['name' => '', 'value' => '150'],
                        ],
                    ],
                ],
            ])
            ->call('enableSchemaStateUpdateHooksForTesting');

        $products = $commercialBidTabulationForm->get('data.products');
        $productKeys = array_keys($products);
        $firstProductSpecificationKeys = array_keys($products[$productKeys[0]]['specifications']);
        $secondProductSpecificationKeys = array_keys($products[$productKeys[1]]['specifications']);

        $commercialBidTabulationForm
            ->set("data.products.{$productKeys[0]}.specifications.{$firstProductSpecificationKeys[0]}.name", 'Price')
            ->assertSet("data.products.{$productKeys[1]}.specifications.{$secondProductSpecificationKeys[0]}.name", 'Price')
            ->assertSet("data.products.{$productKeys[1]}.specifications.{$secondProductSpecificationKeys[0]}.value", '150')
            ->set("data.products.{$productKeys[0]}.specifications.{$firstProductSpecificationKeys[1]}.name", 'Warranty');

        $productsAfterSynchronization = $commercialBidTabulationForm->get('data.products');
        $secondProductSpecifications = $productsAfterSynchronization[$productKeys[1]]['specifications'];
        $newSpecificationKey = array_keys($secondProductSpecifications)[1];

        $this->assertSame('Warranty', $secondProductSpecifications[$newSpecificationKey]['name']);
        $this->assertSame('', $secondProductSpecifications[$newSpecificationKey]['value']);
    }

    public function test_a_product_can_upload_multiple_images_and_documents(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create();

        $commercialBidTabulationForm = Livewire::test(CreateCommercialBidTabulation::class)
            ->assertSee('Product Images and Documents')
            ->fillForm([
                'title' => 'Product Attachments',
                'purchase_plan_item_id' => $purchasePlanItem->id,
                'products' => [
                    [
                        'product_name' => 'Product A',
                        'supplier_name' => 'Supplier A',
                        'specifications' => [
                            ['name' => 'Price', 'value' => '100'],
                        ],
                    ],
                    [
                        'product_name' => 'Product B',
                        'supplier_name' => 'Supplier B',
                        'specifications' => [
                            ['name' => 'Price', 'value' => '150'],
                        ],
                    ],
                ],
            ]);

        $products = $commercialBidTabulationForm->get('data.products');
        $productKey = array_key_first($products);

        $commercialBidTabulationForm
            ->set("data.products.{$productKey}.attachment", [
                UploadedFile::fake()->image('product.png'),
                UploadedFile::fake()->create('specification.pdf', 10, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $commercialBidTabulation = CommercialBidTabulation::query()
            ->where('title', 'Product Attachments')
            ->sole();
        $attachments = array_values($commercialBidTabulation->products)[0]['attachment'];

        $this->assertCount(2, $attachments);
        $this->assertModelExists($commercialBidTabulation);
        Storage::disk('public')->assertExists($attachments[0]);
        Storage::disk('public')->assertExists($attachments[1]);
        $this->assertSame(['png', 'pdf'], array_map(
            fn (string $path): string => pathinfo($path, PATHINFO_EXTENSION),
            $attachments,
        ));
    }

    public function test_supplier_quote_pdf_is_saved_and_shown_on_the_detail_page(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');

        $commercialBidTabulationForm = Livewire::test(CreateCommercialBidTabulation::class)
            ->fillForm([
                'title' => 'Supplier PDF Comparison',
                'suppliers' => [
                    [
                        'supplier_name' => 'Supplier A',
                        'quote_number' => 'Q-1',
                        'quote_date' => '2026-12-30',
                        'valid_until' => '2027-01-30',
                        'is_pkp' => 0,
                        'is_selected' => false,
                    ],
                    [
                        'supplier_name' => 'Supplier B',
                        'quote_number' => 'Q-2',
                        'quote_date' => '2026-12-30',
                        'valid_until' => '2027-01-30',
                        'is_pkp' => 0,
                        'is_selected' => false,
                    ],
                ],
                'items' => [
                    [
                        'product_name' => 'Product',
                        'qty' => 1,
                        'unit' => 'Pcs',
                        'specification' => '',
                        'quotes' => [
                            0 => ['unit_price' => 100, 'shipping_cost' => 0, 'tax_amount' => 0, 'notes' => ''],
                            1 => ['unit_price' => 200, 'shipping_cost' => 0, 'tax_amount' => 0, 'notes' => ''],
                        ],
                    ],
                ],
            ]);

        $commercialBidTabulationForm
            ->set('data.supplier_attachments.0', [
                UploadedFile::fake()->create('supplier-quote.pdf', 10, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $commercialBidTabulation = CommercialBidTabulation::query()
            ->where('title', 'Supplier PDF Comparison')
            ->sole();
        $attachments = $commercialBidTabulation->products[0]['attachment'] ?? [];

        $this->assertCount(1, $attachments);
        $this->assertStringStartsWith('commercial-bid-tabulations/', $attachments[0]);
        Storage::disk('public')->assertExists($attachments[0]);

        Livewire::test(ViewCommercialBidTabulation::class, ['record' => $commercialBidTabulation->getRouteKey()])
            ->assertSee('Lampiran Penawaran')
            ->assertSee('Lihat PDF:')
            ->assertSee(basename($attachments[0]));
    }

    public function test_editing_a_tabulation_loads_existing_attachments_from_the_current_origin(): void
    {
        $this->actingAs(User::factory()->create());
        $examplePath = 'product-comparisons/existing-product.png';
        $this->assertSame('/storage/'.$examplePath, Storage::disk('public')->url($examplePath));

        Storage::fake('public');
        $attachmentPath = UploadedFile::fake()
            ->image('existing-product.png')
            ->store('product-comparisons', 'public');
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create();
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'purchase_plan_item_id' => $purchasePlanItem->id,
            'products' => [
                [
                    'product_name' => 'Product A',
                    'supplier_name' => 'Supplier A',
                    'specifications' => [['name' => 'Price', 'value' => '100']],
                    'attachment' => [$attachmentPath],
                ],
                [
                    'product_name' => 'Product B',
                    'supplier_name' => 'Supplier B',
                    'specifications' => [['name' => 'Price', 'value' => '150']],
                    'attachment' => [],
                ],
            ],
        ]);

        $html = Livewire::test(EditCommercialBidTabulation::class, ['record' => $commercialBidTabulation->getRouteKey()])
            ->assertOk()
            ->html();

        $this->assertStringContainsString(basename($attachmentPath), $html);
        $this->assertSame('/storage/'.$attachmentPath, Storage::disk('public')->url($attachmentPath));
    }

    public function test_a_tabulation_can_be_created_with_manual_specifications_and_viewed_as_a_matrix(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('product-comparisons/laptop-a.png', 'image');
        Storage::disk('public')->put('product-comparisons/laptop-b.png', 'image');
        Storage::disk('public')->put('product-comparisons/specification.pdf', 'document');
        Storage::disk('local')->put('legacy-laptop.png', 'image');
        Storage::disk('local')->buildTemporaryUrlsUsing(
            fn (string $path): string => '/storage/'.$path,
        );
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create([
            'item_name' => 'Laptop',
            'quantity' => 2,
            'unit' => 'unit',
        ]);

        Livewire::test(CreateCommercialBidTabulation::class)
            ->assertOk()
            ->assertSee('Add Supplier Offer')
            ->assertSee('Add Specification')
            ->assertDontSee('Pictures')
            ->fillForm([
                'title' => 'Laptop Comparison',
                'description' => 'Comparing laptops for the design team.',
                'purchase_plan_item_id' => $purchasePlanItem->id,
                'products' => [
                    [
                        'product_name' => 'Laptop A',
                        'supplier_name' => 'Supplier A',
                        'specifications' => [
                            ['name' => 'RAM', 'value' => '16 GB'],
                            ['name' => 'Storage', 'value' => '512 GB SSD'],
                        ],
                    ],
                    [
                        'product_name' => 'Laptop B',
                        'supplier_name' => 'Supplier B',
                        'specifications' => [
                            ['name' => 'RAM', 'value' => '32 GB'],
                            ['name' => 'Processor', 'value' => 'Core i7'],
                        ],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $commercialBidTabulation = CommercialBidTabulation::query()
            ->where('title', 'Laptop Comparison')
            ->sole();
        $commercialBidTabulation->update([
            'products' => [
                [
                    'product_name' => 'Laptop A',
                    'supplier_name' => 'Supplier A',
                    'specifications' => [
                        ['name' => 'RAM', 'value' => '16 GB'],
                        ['name' => 'Storage', 'value' => '512 GB SSD'],
                    ],
                    'attachment' => [
                        'product-comparisons/laptop-a.png',
                        'product-comparisons/specification.pdf',
                        'legacy-laptop.png',
                    ],
                ],
                [
                    'product_name' => 'Laptop B',
                    'supplier_name' => 'Supplier B',
                    'specifications' => [
                        ['name' => 'RAM', 'value' => '32 GB'],
                        ['name' => 'Processor', 'value' => 'Core i7'],
                    ],
                    'attachment' => ['product-comparisons/laptop-b.png'],
                ],
            ],
        ]);
        $commercialBidTabulation->refresh();

        $this->assertDatabaseHas('product_comparisons', [
            'id' => $commercialBidTabulation->id,
            'title' => 'Laptop Comparison',
        ]);
        $this->assertSame($purchasePlanItem->id, $commercialBidTabulation->purchase_plan_item_id);
        $this->assertSame([
            ['name' => 'RAM', 'values' => ['16 GB', '32 GB']],
            ['name' => 'Storage', 'values' => ['512 GB SSD', '-']],
            ['name' => 'Processor', 'values' => ['-', 'Core i7']],
        ], $commercialBidTabulation->commercialBidTabulationMatrix());

        Livewire::test(ViewCommercialBidTabulation::class, ['record' => $commercialBidTabulation->getRouteKey()])
            ->assertOk()
            ->assertSee('Laptop Comparison')
            ->assertSee('Commercial Bid Tabulation Criteria')
            ->assertSee('Laptop A')
            ->assertSee('Supplier B')
            ->assertSee('RAM')
            ->assertSee('16 GB')
            ->assertSee('32 GB')
            ->assertSee('Storage')
            ->assertSee('512 GB SSD')
            ->assertSee('Processor')
            ->assertSee('Core i7')
            ->assertSeeHtml('alt="Laptop A picture"')
            ->assertSeeHtml('alt="Laptop B picture"')
            ->assertSeeHtml('<dialog')
            ->assertSeeHtml('@click="$refs.imagePreview.showModal()"')
            ->assertSeeHtml('@click="$refs.imagePreview.close()"')
            ->assertDontSeeHtml('<a href="'.Storage::disk('public')->url('product-comparisons/laptop-a.png').'"')
            ->assertSeeHtml('src="'.Storage::disk('public')->url('product-comparisons/laptop-a.png').'"')
            ->assertSeeHtml('src="'.Storage::disk('public')->url('product-comparisons/laptop-b.png').'"')
            ->assertSeeHtml('class="h-12 w-12 rounded-lg object-cover"')
            ->assertSeeHtml('href="'.Storage::disk('public')->url('product-comparisons/specification.pdf').'"')
            ->assertSee('specification.pdf')
            ->assertSeeHtml('src="/storage/legacy-laptop.png"');
    }

    public function test_a_tabulation_cannot_be_saved_with_only_one_product(): void
    {
        $this->actingAs(User::factory()->create());
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create();

        Livewire::test(CreateCommercialBidTabulation::class)
            ->fillForm([
                'title' => 'Laptop Comparison',
                'purchase_plan_item_id' => $purchasePlanItem->id,
                'products' => [
                    [
                        'product_name' => 'Laptop A',
                        'supplier_name' => 'Supplier A',
                        'specifications' => [
                            ['name' => 'RAM', 'value' => '16 GB'],
                        ],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['products' => 'min']);

        $this->assertDatabaseCount('product_comparisons', 0);
    }

    public function test_a_selected_supplier_offer_can_be_used_as_the_purchase_request_source(): void
    {
        $this->actingAs(User::factory()->create());
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create([
            'item_name' => 'Network Switch',
            'quantity' => 3,
            'unit' => 'unit',
        ]);

        Livewire::test(CreateCommercialBidTabulation::class)
            ->fillForm([
                'title' => 'Network Switch Offers',
                'purchase_plan_item_id' => $purchasePlanItem->id,
                'selection_rationale' => 'The selected offer meets the required specifications.',
                'products' => [
                    [
                        'product_name' => '24-port Switch',
                        'supplier_name' => 'Supplier A',
                        'unit_price' => 1000000,
                        'quote_number' => 'Q-100',
                        'quote_date' => '2026-11-20',
                        'valid_until' => '2026-12-20',
                        'shipping_cost' => 50000,
                        'tax_amount' => 30000,
                        'is_selected' => true,
                        'specifications' => [
                            ['name' => 'Ports', 'value' => '24'],
                        ],
                    ],
                    [
                        'product_name' => '24-port Switch',
                        'supplier_name' => 'Supplier B',
                        'specifications' => [
                            ['name' => 'Ports', 'value' => '24'],
                        ],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $commercialBidTabulation = CommercialBidTabulation::query()
            ->where('title', 'Network Switch Offers')
            ->sole();

        $this->assertTrue($commercialBidTabulation->isReadyForPurchaseRequest());
        $this->assertSame('Supplier A', $commercialBidTabulation->selectedOffer()['supplier_name']);
        $this->assertSame(
            ['Rp 1.000.000', '-'],
            collect($commercialBidTabulation->commercialBidTabulationMatrix())->firstWhere('name', 'Quoted Unit Price')['values'],
        );
        $this->assertSame(
            ['Rp 3.080.000', '-'],
            collect($commercialBidTabulation->commercialBidTabulationMatrix())->firstWhere('name', 'Total Quoted Cost')['values'],
        );
    }
}
