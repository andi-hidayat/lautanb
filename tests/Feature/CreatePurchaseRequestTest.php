<?php

namespace Tests\Feature;

use App\Actions\CommercialBidTabulations\ValidatePurchaseRequestCommercialBidTabulationSources;
use App\Actions\PurchaseRequests\IssuePurchaseRequestDocument;
use App\Actions\PurchaseRequests\PreparePurchasePlanAttachments;
use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\ViewPurchaseRequest;
use App\Models\CommercialBidTabulation;
use App\Models\Employee;
use App\Models\InspectionReport;
use App\Models\PettyCash;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CreatePurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_create_page_renders_the_purchase_request_sheet(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertSee('PT LAUTAN BERKAH')
            ->assertSee('INTERNASIONAL')
            ->assertSee('FORM PERMINTAAN DANA')
            ->assertSee('Doc. Number')
            ->assertSee('Rev. Number')
            ->assertSee('Issue Date')
            ->assertSee('Effective Date')
            ->assertSee('PPN')
            ->assertSee('PPh')
            ->assertDontSee('Description')
            ->assertSee('page')
            ->assertSee('Purchase Title')
            ->assertSee('Requested by')
            ->assertSee('Waktu Pengajuan')
            ->assertSee('Comment')
            ->assertSee('Keterangan')
            ->assertDontSee('Purchase Tipe')
            ->assertDontSee('Shipping')
            ->assertSee('Referensi')
            ->assertSee('Belum ada lampiran referensi. Pilih referensi pada item untuk menambahkan dokumen ke lampiran ini.')
            ->assertFormFieldExists('image_attachments')
            ->assertFormFieldExists('pdf_attachments')
            ->assertDontSee('Lampirkan PO / SO')
            ->assertDontSee('Pilih PO atau SO yang Anda buat sendiri.')
            ->assertSee('Tambah Item')
            ->assertSee('Grand Total (IDR)')
            ->assertFormSet([
                'purchase_request_number' => '001/LBI/IT/IX/26',
            ]);
    }

    public function test_a_selected_reference_is_rendered_as_a_removable_document_attachment(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $report = InspectionReport::query()->create([
            'inspection_number' => 'IR-ATT-1',
            'title' => 'Pemeriksaan mesin utama',
            'description' => 'Pemeriksaan berkala.',
            'document_report_type' => 'Inspeksi',
        ]);

        $page = Livewire::test(CreatePurchaseRequest::class)
            ->set('data.items', [
                'reference-test' => [
                    'reference' => ['inspection-report:'.$report->getKey()],
                ],
            ])
            ->assertSee('Lampiran Referensi')
            ->assertSee('IR-ATT-1')
            ->assertSee('Pemeriksaan mesin utama')
            ->assertSee('Hapus Lampiran')
            ->assertSee('purchase-request-remove-reference');

        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($page->html());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);

        $xpath = new \DOMXPath($document);
        $attachmentSection = $xpath->query('//section[.//h2[normalize-space(.)="Lampiran"]]')->item(0);
        $referenceSection = $xpath->query('//section[.//h2[normalize-space(.)="Lampiran Referensi"]]')->item(0);

        $this->assertNotNull($attachmentSection);
        $this->assertNotNull($referenceSection);
        $this->assertStringContainsString('Lampiran Gambar', $attachmentSection->textContent);
        $this->assertStringContainsString('Lampiran Dokumen PDF', $attachmentSection->textContent);
        $this->assertStringNotContainsString('Lampirkan PO / SO', $attachmentSection->textContent);
        $this->assertStringNotContainsString('Lampiran Referensi', $attachmentSection->textContent);
        $this->assertStringContainsString('IR-ATT-1', $referenceSection->textContent);
        $this->assertStringNotContainsString('Lampiran Dokumen PDF', $referenceSection->textContent);
        $this->assertStringNotContainsString('Lampirkan PO / SO', $referenceSection->textContent);
    }

    public function test_a_legacy_product_comparison_reference_renders_as_a_commercial_bid_tabulation(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'title' => 'Legacy Bid Tabulation',
        ]);

        Livewire::test(CreatePurchaseRequest::class)
            ->set('data.items', [
                'legacy-reference' => [
                    'reference' => ['product-comparison:'.$commercialBidTabulation->getKey()],
                ],
            ])
            ->assertSee('Commercial Bid Tabulation — Legacy Bid Tabulation')
            ->assertSee('product-comparison:'.$commercialBidTabulation->getKey());
    }

    public function test_petty_cash_records_are_available_as_purchase_request_references(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $pettyCash = PettyCash::query()->create([
            'number' => 17,
            'date' => '2026-10-28',
            'pr_number' => 'PR-PETTY-17',
            'coa' => '5101',
            'description' => 'Kas operasional',
            'debit' => 12500,
            'credit' => 0,
            'balance' => 12500,
            'items' => [[
                'number' => 17,
                'date' => '2026-10-28',
                'pr_number' => 'PR-PETTY-17',
                'coa' => '5101',
                'description' => 'Kas operasional',
                'debit' => 12500,
                'credit' => 0,
                'balance' => 12500,
            ]],
        ]);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertSee('Kas Kecil — #17 — Kas operasional')
            ->set('data.items', [
                'petty-cash-reference' => [
                    'reference' => ['petty-cash:'.$pettyCash->getKey()],
                ],
            ])
            ->assertSee('Lampiran Referensi')
            ->assertSee('Buku Kas Kecil')
            ->assertSee('PR-PETTY-17')
            ->assertSee('5101')
            ->assertSee('purchase-request-remove-reference');
    }

    public function test_the_create_form_restores_its_draft_after_refresh(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->set('data.title', 'Draft pengadaan komputer')
            ->call('saveCreateFormDraft');

        Livewire::test(CreatePurchaseRequest::class)
            ->assertSet('data.title', 'Draft pengadaan komputer');
    }

    public function test_a_purchase_request_can_be_created_with_items(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Permintaan Laptop Baru',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'document_number' => 'FORGED-DOC',
                'revision_number' => '99',
                'issue_date' => '2000-01-01',
                'effective_date' => '2000-01-01',
                'purchase_request_number' => 'FORGED-NUMBER',
                'comment' => 'Prioritaskan pengiriman sebelum akhir bulan.',
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'finance_senior_staff_lbi_signature' => 'data:image/png;base64,Zm9yZ2Vk',
                'items' => [
                    [
                        'item_required_name' => 'MacBook Pro M3',
                        'description' => 'Untuk kebutuhan tim pengembangan.',
                        'unit_price' => 25000000,
                        'quantity' => 2,
                        'total_cost' => 50000000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $user->id,
            'account_payment_mode' => 'single',
            'pay_to' => 'PT Contoh',
            'bank_merchant_name' => 'BCA',
            'account_number' => '123456789',
            'division' => 'it',
            'document_number' => 'FRM-IT',
            'revision_number' => '02',
            'issue_date' => '2026-09-15 00:00:00',
            'effective_date' => '2026-01-01 00:00:00',
            'purchase_request_number' => '001/LBI/IT/IX/26',
            'comment' => 'Prioritaskan pengiriman sebelum akhir bulan.',
            'finance_senior_staff_lbi_signature' => null,
        ]);

        $this->assertDatabaseHas('purchase_request_items', [
            'item_required_name' => 'MacBook Pro M3',
            'description' => 'Untuk kebutuhan tim pengembangan.',
            'unit_price' => 25000000,
            'quantity' => 2,
            'total_cost' => 50000000,
        ]);
    }

    public function test_non_numeric_item_tax_amounts_are_rejected_before_creation(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $component = Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Purchase request with invalid tax amounts',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [
                    [
                        'item_required_name' => 'Laptop',
                        'unit_price' => 10000000,
                        'quantity' => 1,
                        'tax_amount' => 'Nesciunt nemo unde',
                        'pph_amount' => 'Rerum sit libero qui',
                    ],
                ],
            ]);

        $itemKey = array_key_first($component->get('data.items'));

        $component
            ->call('create')
            ->assertHasFormErrors([
                "items.{$itemKey}.tax_amount" => 'numeric',
                "items.{$itemKey}.pph_amount" => 'numeric',
            ]);

        $this->assertDatabaseMissing('purchase_requests', [
            'title' => 'Purchase request with invalid tax amounts',
        ]);
    }

    public function test_a_purchase_request_can_store_private_image_and_pdf_attachments(): void
    {
        Storage::fake('local');

        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);
        $pdf = Pdf::loadHTML('<h1>Purchase request attachment</h1>')->output();
        $pdfAttachment = UploadedFile::fake()->createWithContent('quotation.pdf', $pdf);
        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);
        $imageAttachment = UploadedFile::fake()->createWithContent('evidence.png', $imageContents);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Purchase request with attachment',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'image_attachments' => [$imageAttachment],
                'pdf_attachments' => [$pdfAttachment],
                'items' => [
                    [
                        'item_required_name' => 'Laptop',
                        'unit_price' => 10000000,
                        'quantity' => 1,
                        'total_cost' => 10000000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $purchaseRequest = PurchaseRequest::query()
            ->where('title', 'Purchase request with attachment')
            ->firstOrFail();
        $this->assertCount(2, $purchaseRequest->attachments);
        $this->assertSame('png', strtolower(pathinfo($purchaseRequest->attachments[0], PATHINFO_EXTENSION)));
        $this->assertSame('pdf', strtolower(pathinfo($purchaseRequest->attachments[1], PATHINFO_EXTENSION)));
        $this->assertStringStartsWith(
            'purchase-request-attachments/'.$user->id.'/',
            $purchaseRequest->attachments[0],
        );
        Storage::disk('local')->assertExists($purchaseRequest->attachments[0]);
        Storage::disk('local')->assertExists($purchaseRequest->attachments[1]);
    }

    public function test_a_selected_purchase_order_and_its_pdf_attachments_are_added_to_the_request(): void
    {
        Storage::fake('local');

        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $user->id,
            'document_type' => 'purchase_order',
            'order_number' => '058/PO-LBI/IX/26',
            'purchase_item_name' => 'Pengadaan Laptop',
        ]);
        $planPdfPath = 'purchase-plan-item-attachments/'.$user->id.'/spesifikasi-laptop.pdf';
        Storage::disk('local')->put(
            $planPdfPath,
            Pdf::loadHTML('<h1>Spesifikasi laptop dari PO</h1>')->output(),
        );
        PurchasePlanItem::factory()
            ->for($purchasePlan)
            ->create([
                'item_name' => 'Laptop',
                'pdf_attachments' => [$planPdfPath],
            ]);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Permintaan laptop dari PO',
                'needed_at' => '2026-11-01',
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
            ])
            ->set('data.purchase_plan_ids', [$purchasePlan->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $purchaseRequest = PurchaseRequest::query()
            ->where('title', 'Permintaan laptop dari PO')
            ->firstOrFail();
        $this->assertCount(2, $purchaseRequest->attachments);
        $this->assertStringContainsString('058-po-lbi-ix-26', $purchaseRequest->attachments[0]);
        $this->assertStringContainsString('spesifikasi-laptop', $purchaseRequest->attachments[1]);
        $this->assertSame($purchaseRequest->attachments, $purchaseRequest->packetAttachmentPaths());

        foreach ($purchaseRequest->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment);
            $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($attachment));
        }

        Livewire::test(ViewPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->assertSee($purchaseRequest->attachments[0])
            ->assertSee($purchaseRequest->attachments[1]);
    }

    public function test_a_purchase_order_from_another_company_cannot_be_attached_to_a_request(): void
    {
        $user = $this->userInDivision('it');
        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lba',
            'document_type' => 'purchase_order',
        ]);

        try {
            app(PreparePurchasePlanAttachments::class)->handle($user, 'lbi', [$purchasePlan->id]);
            $this->fail('A Purchase Order from another company must not be attached.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'PO/SO yang dipilih harus dibuat oleh akun Anda dan berasal dari perusahaan permintaan.',
                $exception->errors()['purchase_plan_ids'][0],
            );
        }
    }

    public function test_purchase_plans_remain_available_as_references_without_an_attachment_picker(): void
    {
        $user = $this->userInDivision('it');
        $otherUser = User::factory()->create();
        $this->configureDivisionDocuments('it');
        PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $user->id,
            'document_type' => 'purchase_order',
            'order_number' => '001/PO-LBI/IX/26',
            'purchase_item_name' => 'OWN-PO-PLAN',
        ]);
        PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $user->id,
            'document_type' => 'service_order',
            'order_number' => '001/SO-LBI/IT/IX/26',
            'purchase_item_name' => 'OWN-SO-PLAN',
        ]);
        PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $otherUser->id,
            'document_type' => 'purchase_order',
            'order_number' => '002/PO-LBI/IX/26',
            'purchase_item_name' => 'OTHER-USER-PLAN',
        ]);
        PurchasePlan::factory()->create([
            'company' => 'lbi',
            'document_type' => 'purchase_order',
            'order_number' => '003/PO-LBI/IX/26',
            'purchase_item_name' => 'UNASSIGNED-LEGACY-PLAN',
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertSee('OWN-PO-PLAN')
            ->assertSee('OWN-SO-PLAN')
            ->assertSee('OTHER-USER-PLAN')
            ->assertSee('UNASSIGNED-LEGACY-PLAN')
            ->assertDontSee('Lampirkan PO / SO')
            ->assertDontSee('Pilih PO atau SO yang Anda buat sendiri.');
    }

    public function test_a_service_order_created_by_the_current_user_can_be_attached(): void
    {
        Storage::fake('local');
        $user = $this->userInDivision('it');
        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $user->id,
            'document_type' => 'service_order',
            'order_number' => '001/SO-LBI/IT/IX/26',
            'purchase_item_name' => 'Service order attachment test',
        ]);

        $attachments = app(PreparePurchasePlanAttachments::class)->handle(
            $user,
            'lbi',
            [$purchasePlan->id],
        );

        $this->assertCount(1, $attachments);
        $this->assertStringContainsString('service-order', $attachments[0]);
        Storage::disk('local')->assertExists($attachments[0]);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($attachments[0]));
    }

    public function test_a_purchase_plan_created_by_another_user_cannot_be_attached(): void
    {
        $user = $this->userInDivision('it');
        $anotherUser = User::factory()->create();
        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lbi',
            'created_by' => $anotherUser->id,
            'document_type' => 'purchase_order',
        ]);

        try {
            app(PreparePurchasePlanAttachments::class)->handle($user, 'lbi', [$purchasePlan->id]);
            $this->fail('A Purchase Plan created by another user must not be attached.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'PO/SO yang dipilih harus dibuat oleh akun Anda dan berasal dari perusahaan permintaan.',
                $exception->errors()['purchase_plan_ids'][0],
            );
        }
    }

    public function test_a_user_with_permission_can_assign_a_different_account_to_each_item(): void
    {
        $user = $this->userInDivision('it');
        $user->forceFill(['can_use_per_item_payment_accounts' => true])->save();
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertFormFieldExists('use_per_item_accounts')
            ->assertSee('role="group"', escape: false)
            ->fillForm([
                'title' => 'Pembelian dengan rekening berbeda',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'use_per_item_accounts' => true,
                'items' => [
                    [
                        'item_required_name' => 'Laptop',
                        'unit_price' => 10000000,
                        'quantity' => 1,
                        'total_cost' => 10000000,
                        'pay_to' => 'Supplier Laptop',
                        'bank_merchant_name' => 'Bank A',
                        'account_number' => '111111',
                    ],
                    [
                        'item_required_name' => 'Monitor',
                        'unit_price' => 2000000,
                        'quantity' => 2,
                        'total_cost' => 4000000,
                        'pay_to' => 'Supplier Monitor',
                        'bank_merchant_name' => 'Bank B',
                        'account_number' => '222222',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Pembelian dengan rekening berbeda',
            'account_payment_mode' => 'per_item',
            'pay_to' => null,
            'bank_merchant_name' => null,
            'account_number' => null,
        ]);
        $this->assertDatabaseHas('purchase_request_items', [
            'item_required_name' => 'Laptop',
            'pay_to' => 'Supplier Laptop',
            'bank_merchant_name' => 'Bank A',
            'account_number' => '111111',
        ]);
        $this->assertDatabaseHas('purchase_request_items', [
            'item_required_name' => 'Monitor',
            'pay_to' => 'Supplier Monitor',
            'bank_merchant_name' => 'Bank B',
            'account_number' => '222222',
        ]);

        $purchaseRequest = PurchaseRequest::with('items')
            ->where('title', 'Pembelian dengan rekening berbeda')
            ->firstOrFail();
        $renderedForm = view('purchase-requests.form-sheet', [
            'purchaseRequest' => $purchaseRequest,
        ])->render();

        $this->assertStringContainsString('Pay To: Supplier Laptop', $renderedForm);
        $this->assertStringContainsString('Rekening: 111111', $renderedForm);
        $this->assertStringContainsString('Pay To: Supplier Monitor', $renderedForm);
        $this->assertStringContainsString('Rekening: 222222', $renderedForm);
    }

    public function test_a_user_without_permission_cannot_activate_per_item_payment_mode(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $component = Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Permintaan rekening tanpa izin',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'Supplier',
                'bank_merchant_name' => 'Bank',
                'account_number' => '123456',
                'use_per_item_accounts' => true,
                'items' => [
                    [
                        'item_required_name' => 'Laptop',
                        'unit_price' => 10000000,
                        'quantity' => 1,
                        'total_cost' => 10000000,
                        'pay_to' => 'Supplier Laptop',
                        'bank_merchant_name' => 'Bank A',
                        'account_number' => '111111',
                    ],
                ],
            ]);

        $component
            ->set('data.pay_to', 'Supplier')
            ->set('data.bank_merchant_name', 'Bank')
            ->set('data.account_number', '123456')
            ->assertSet('data.use_per_item_accounts', true)
            ->call('create')
            ->assertHasFormErrors([
                'use_per_item_accounts' => 'Akun Anda tidak diizinkan menggunakan rekening berbeda untuk setiap item.',
            ]);

        $this->assertDatabaseMissing('purchase_requests', [
            'title' => 'Permintaan rekening tanpa izin',
        ]);
    }

    public function test_a_purchase_request_item_reference_can_be_entered_and_saved(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Permintaan Peralatan',
                'needed_at' => '2026-11-01',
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
                        'reference' => 'Penawaran internal Q-123',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_request_items', [
            'item_required_name' => 'Laptop',
            'reference' => 'Penawaran internal Q-123',
        ]);
    }

    public function test_a_selected_reference_is_saved_as_text_on_its_purchase_request_item(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $report = InspectionReport::query()->create([
            'inspection_number' => 'IR-PR-1',
            'title' => 'Pemeriksaan mesin utama',
            'description' => 'Pemeriksaan berkala.',
            'document_report_type' => 'Inspeksi',
        ]);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'title' => 'Permintaan Perpanjangan Sertifikat',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [
                    [
                        'item_required_name' => 'Perpanjangan sertifikat',
                        'unit_price' => 5000000,
                        'quantity' => 1,
                        'reference' => ['inspection-report:'.$report->getKey()],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_request_items', [
            'item_required_name' => 'Perpanjangan sertifikat',
            'reference' => 'inspection-report:'.$report->getKey(),
        ]);
    }

    public function test_a_selected_commercial_bid_tabulation_offer_populates_a_purchase_request_item(): void
    {
        $user = $this->userInDivision('it');
        $this->configureDivisionDocuments('it');
        $this->actingAs($user);

        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create([
            'item_name' => 'Network Switch',
            'quantity' => 3,
            'unit' => 'unit',
        ]);
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'title' => 'Network Switch Offers',
            'purchase_plan_item_id' => $purchasePlanItem->id,
            'selection_rationale' => 'Meets the required specifications and delivery timeline.',
            'products' => [
                [
                    'product_name' => '24-port Switch',
                    'supplier_name' => 'Supplier A',
                    'unit_price' => 1000000,
                    'quote_number' => 'Q-100',
                    'shipping_cost' => 50000,
                    'tax_amount' => 30000,
                    'is_selected' => true,
                ],
                [
                    'product_name' => '24-port Switch',
                    'supplier_name' => 'Supplier B',
                    'unit_price' => 1100000,
                ],
            ],
        ]);

        $component = Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'company' => 'lbi',
                'title' => 'Network Switch Purchase',
                'needed_at' => '2026-12-15',
                'requested_by' => $user->id,
                'pay_to' => 'Supplier A',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [[]],
            ]);

        $itemKey = array_key_first($component->get('data.items'));

        $component
            ->set("data.items.{$itemKey}.product_comparison_id", $commercialBidTabulation->id)
            ->assertSet("data.items.{$itemKey}.reference", 'Network Switch Offers — Quote Q-100')
            ->set("data.items.{$itemKey}.pph_amount", 5000)
            ->assertSet("data.items.{$itemKey}.total_cost", 3085000)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_request_items', [
            'product_comparison_id' => $commercialBidTabulation->id,
            'item_required_name' => 'Network Switch',
            'supplier_name' => 'Supplier A',
            'unit' => 'unit',
            'unit_price' => 1000000,
            'quantity' => 3,
            'shipping_cost' => 50000,
            'tax_amount' => 30000,
            'pph_amount' => 5000,
            'reference' => 'Network Switch Offers — Quote Q-100',
            'total_cost' => 3085000,
        ]);

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Network Switch Purchase',
            'total_cost' => 3085000,
            'comment' => null,
        ]);
    }

    public function test_a_tabulation_from_another_company_cannot_be_used_as_a_request_source(): void
    {
        $purchasePlan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $purchasePlanItem = PurchasePlanItem::factory()->for($purchasePlan)->create();
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'purchase_plan_item_id' => $purchasePlanItem->id,
            'selection_rationale' => 'Selected based on technical requirements.',
            'products' => [
                [
                    'product_name' => 'Product A',
                    'supplier_name' => 'Supplier A',
                    'unit_price' => 1000,
                    'is_selected' => true,
                ],
            ],
        ]);

        try {
            app(ValidatePurchaseRequestCommercialBidTabulationSources::class)->handle([
                ['product_comparison_id' => $commercialBidTabulation->id],
            ], 'lba');
            $this->fail('A comparison belonging to another company should not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Commercial Bid Tabulation harus berasal dari Purchase Plan perusahaan yang sama dan memiliki satu penawaran terpilih.',
                $exception->errors()['data.items.0.product_comparison_id'][0],
            );
        }
    }

    public function test_a_user_with_lba_access_can_create_a_request_for_lba(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $user = $this->userInDivision('operational');
        $user->update([
            'can_create_pr_lba' => true,
            'can_sign_pr_lba' => false,
        ]);
        $this->configureDivisionDocuments('operational');
        PurchaseRequestDocumentSetting::create([
            'company' => 'lba',
            'division' => 'operational',
            'document_number' => 'FRM-LBA',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBA',
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->fillForm([
                'company' => 'lba',
                'title' => 'Permintaan Operasional LBA',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [
                    [
                        'item_required_name' => 'Peralatan operasional',
                        'unit_price' => 100000,
                        'quantity' => 1,
                        'total_cost' => 100000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Permintaan Operasional LBA',
            'requested_by' => $user->id,
            'company' => 'lba',
            'approval_flow' => 'lba',
            'document_number' => 'FRM-LBA',
            'purchase_request_number' => '001/LBA/OPS/IX/26',
        ]);
    }

    public function test_a_user_with_only_lba_create_access_defaults_to_lba(): void
    {
        $this->travelTo('2026-09-15 10:00:00');
        $user = $this->userInDivision('operational');
        $user->update([
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => true,
        ]);
        $this->assertTrue($user->fresh()->canCreatePurchaseRequestsFor('lba'));
        PurchaseRequestDocumentSetting::create([
            'company' => 'lba',
            'division' => 'operational',
            'document_number' => 'FRM-LBA',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBA',
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertOk()
            ->assertFormFieldExists('title')
            ->fillForm([
                'title' => 'Permintaan Operasional LBA',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [
                    [
                        'item_required_name' => 'Peralatan operasional',
                        'unit_price' => 100000,
                        'quantity' => 1,
                        'total_cost' => 100000,
                    ],
                ],
            ])
            ->call('create');

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Permintaan Operasional LBA',
            'requested_by' => $user->id,
            'company' => 'lba',
            'approval_flow' => 'lba',
            'document_number' => 'FRM-LBA',
            'purchase_request_number' => '001/LBA/OPS/IX/26',
        ]);
    }

    public function test_an_it_user_can_attach_their_lba_purchase_order_to_an_lba_request(): void
    {
        Storage::fake('local');
        $this->travelTo('2026-09-15 10:00:00');

        $user = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'company' => 'lba',
                'division' => 'it',
            ])->id,
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => true,
        ]);
        PurchaseRequestDocumentSetting::create([
            'company' => 'lba',
            'division' => 'it',
            'document_number' => 'FRM-LBA-IT',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBA/IT',
        ]);
        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lba',
            'created_by' => $user->id,
            'document_type' => 'purchase_order',
            'order_number' => '002/PO-LBA/XII/26',
            'purchase_item_name' => 'Pengadaan Perangkat IT',
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePurchaseRequest::class)
            ->assertFormSet([
                'company' => 'lba',
                'division' => 'it',
            ])
            ->assertSeeInOrder([
                'accounting.staff.lbi',
                'finance.senior_staff.lbi',
                'accounting.supervisor.lbi',
                'president_director.lba',
            ])
            ->fillForm([
                'title' => 'Permintaan Perangkat IT LBA',
                'needed_at' => '2026-11-01',
                'requested_by' => $user->id,
                'pay_to' => 'PT Contoh',
                'bank_merchant_name' => 'BCA',
                'account_number' => '123456789',
                'items' => [
                    [
                        'item_required_name' => 'Perangkat IT',
                        'unit_price' => 1000000,
                        'quantity' => 1,
                        'total_cost' => 1000000,
                    ],
                ],
            ])
            ->set('data.purchase_plan_ids', [$purchasePlan->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $purchaseRequest = PurchaseRequest::query()
            ->where('title', 'Permintaan Perangkat IT LBA')
            ->firstOrFail();

        $this->assertSame('lba', $purchaseRequest->company);
        $this->assertSame('001/LBA/IT/IX/26', $purchaseRequest->purchase_request_number);
        $this->assertCount(1, $purchaseRequest->attachments);
        Storage::disk('local')->assertExists($purchaseRequest->attachments[0]);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($purchaseRequest->attachments[0]));
    }

    public function test_a_user_cannot_create_a_request_for_a_company_without_create_access(): void
    {
        $user = $this->userInDivision('operational');

        $this->expectException(AuthorizationException::class);

        app(IssuePurchaseRequestDocument::class)->forCreator($user, 'lba');
    }

    private function userInDivision(string $division): User
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => $division,
        ]);

        return User::factory()->create([
            'employee_id' => $employee->id,
        ]);
    }

    private function configureDivisionDocuments(string $division): void
    {
        PurchaseRequestDocumentSetting::create([
            'division' => $division,
            'document_number' => 'FRM-'.strtoupper($division),
            'revision_number' => '02',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/'.strtoupper($division),
        ]);
    }
}
