<?php

namespace Tests\Feature;

use App\Actions\PurchaseRequests\GeneratePurchaseRequestPacket;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\PurchaseRequests\Pages\EditPurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\ViewPurchaseRequest;
use App\Models\CommercialBidTabulation;
use App\Models\Employee;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\PurchaseRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PurchaseRequestPacketTest extends TestCase
{
    use RefreshDatabase;

    public function test_final_president_director_approval_generates_a_merged_private_pdf_packet(): void
    {
        $this->travelTo('2026-11-29 09:15:00');
        Storage::fake('local');
        Storage::fake('public');

        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);
        Storage::disk('public')->put('purchase-plans/plan-photo.png', $imageContents);
        $quotationPdf = Pdf::loadHTML('<h1>Quotation evidence included</h1>')->output();
        Storage::disk('public')->put('product-comparisons/quotation.pdf', $quotationPdf);

        $plan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $planItem = PurchasePlanItem::factory()
            ->for($plan)
            ->create([
                'item_name' => 'Workstation',
                'attachment' => 'purchase-plans/plan-photo.png',
            ]);
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'purchase_plan_item_id' => $planItem->id,
            'title' => 'Workstation offers',
            'selection_rationale' => 'Best value',
            'products' => [[
                'product_name' => 'Workstation model A',
                'supplier_name' => 'Supplier A',
                'unit_price' => 12000000,
                'is_selected' => true,
                'attachment' => 'product-comparisons/quotation.pdf',
            ]],
        ]);
        $requester = User::factory()->create();
        $purchaseRequest = PurchaseRequest::create([
            'title' => 'IT workstation purchase',
            'description' => 'Replacement devices for the IT team',
            'comment' => 'Please deliver before the next deployment.',
            'purchase_tipe' => 'Operational',
            'pay_to' => 'Supplier A',
            'bank_merchant_name' => 'Bank Nusantara',
            'account_number' => '9988776655',
            'requested_by' => $requester->id,
            'company' => 'lbi',
            'division' => 'it',
            'purchase_request_number' => 'PR-LBI-2026-001',
            'status' => PurchaseRequestStatus::PresidentDirectorLbi,
            'user_signature' => $this->signatureDataUri($imageContents),
            'approval_steps' => [
                [
                    'stage' => SignaturePosition::User->value,
                    'approver_type' => 'requester',
                    'position' => null,
                    'division' => null,
                    'signer_name' => null,
                ],
                [
                    'stage' => SignaturePosition::PresidentDirectorLbi->value,
                    'approver_type' => 'position',
                    'position' => 'president_director',
                    'division' => null,
                    'company' => 'lbi',
                    'signer_name' => null,
                ],
            ],
        ]);
        $purchaseRequest->items()->create([
            'item_required_name' => 'Workstation',
            'description' => 'Development workstation with dual monitors.',
            'product_comparison_id' => $commercialBidTabulation->id,
            'supplier_name' => 'Supplier A',
            'unit' => 'unit',
            'unit_price' => 12000000,
            'quantity' => 1,
            'shipping_cost' => 100000,
            'tax_amount' => 1320000,
            'pph_amount' => 50000,
            'total_cost' => 13470000,
        ]);
        $presidentDirector = User::factory()->admin()->create();

        $this->travelTo('2026-11-29 10:45:30');
        $this->actingAs($presidentDirector);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->set('data.president_director_lbi_signature', $this->signatureDataUri($imageContents))
            ->call('approve')
            ->assertHasNoErrors();

        $purchaseRequest->refresh();
        $this->assertTrue($purchaseRequest->isFullyApprovedByPresidentDirector());
        $this->assertSame(
            'purchase-request-packets/'.$purchaseRequest->getKey().'.pdf',
            $purchaseRequest->packet_pdf_path,
        );
        Storage::disk('local')->assertExists($purchaseRequest->packet_pdf_path);

        $textExtraction = new Process([
            'gs',
            '-q',
            '-dNOPAUSE',
            '-dBATCH',
            '-sDEVICE=txtwrite',
            '-sOutputFile=-',
            Storage::disk('local')->path($purchaseRequest->packet_pdf_path),
        ]);
        $textExtraction->mustRun();
        $packetText = preg_replace('/\s+/', ' ', $textExtraction->getOutput());
        $this->assertIsString($packetText);
        $this->assertStringContainsString('Quotation evidence included', $packetText);
        $this->assertStringNotContainsString('IT workstation purchase', $packetText);
        $this->assertStringContainsString('Development', $packetText);
        $this->assertStringContainsString('workstation with', $packetText);
        $this->assertStringContainsString('dual monitors.', $packetText);
        $this->assertStringContainsString('Pay To: Supplier A', $packetText);
        $this->assertStringContainsString('Bank/Merchant:', $packetText);
        $this->assertStringContainsString('Nusantara', $packetText);
        $this->assertStringContainsString('Rekening:', $packetText);
        $this->assertStringContainsString('9988776655', $packetText);
        $this->assertStringNotContainsString('Deskripsi', $packetText);
        $this->assertStringNotContainsString('Replacement devices for the IT team', $packetText);
        $this->assertStringContainsString('Please deliver before the next deployment.', $packetText);
        $this->assertStringContainsString('29-11-2026 09:15:00', $packetText);
        $this->assertStringContainsString('29-11-2026 10:45:30', $packetText);
        $this->assertStringContainsString('Sub Total (IDR)', $packetText);
        $this->assertStringContainsString('Biaya Pengiriman (IDR)', $packetText);
        $this->assertStringContainsString('PPN 11% (IDR)', $packetText);
        $this->assertStringContainsString('PPh (IDR)', $packetText);
        $this->assertStringContainsString('Grand Total (IDR)', $packetText);
        $this->assertStringContainsString('50.000', $packetText);
        $this->assertStringContainsString('13.470.000', $packetText);

        $this->get(route('purchase-requests.packet', $purchaseRequest))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=PR-LBI-2026-001.pdf');
    }

    public function test_generated_packet_keeps_seven_signatures_in_one_row(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $image = UploadedFile::fake()->image('signature.png', 20, 20);
        $signature = $this->signatureDataUri($image->getContent());
        $positions = [
            SignaturePosition::User,
            SignaturePosition::FinanceSeniorStaffLbi,
            SignaturePosition::AccountingStaffLbi,
            SignaturePosition::AccountingSupervisorLbi,
            SignaturePosition::OperationalFleetManagerLba,
            SignaturePosition::OperationalFleetDirectorLba,
            SignaturePosition::PresidentDirectorLbi,
        ];
        $approvalSteps = array_map(
            static fn (SignaturePosition $position): array => [
                'stage' => $position->value,
                'approver_type' => $position === SignaturePosition::User ? 'requester' : 'position',
                'position' => null,
                'division' => null,
                'company' => 'lbi',
                'signer_name' => null,
            ],
            $positions,
        );
        $signatureValues = array_fill_keys(
            array_map(
                static fn (SignaturePosition $position): string => $position->signatureField(),
                $positions,
            ),
            $signature,
        );
        $purchaseRequest = PurchaseRequest::create([
            'title' => 'Request with seven signatures',
            'requested_by' => User::factory()->create()->id,
            'company' => 'lbi',
            'division' => 'it',
            'status' => PurchaseRequestStatus::Approved,
            'approval_steps' => $approvalSteps,
            ...$signatureValues,
        ]);
        $packetPath = 'purchase-request-packets/'.$purchaseRequest->getKey().'.pdf';
        $purchaseRequest->forceFill(['packet_pdf_path' => $packetPath])->save();
        Storage::disk('local')->put($packetPath, '%PDF-old-layout');
        $viewData = null;
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('loadView')
            ->once()
            ->withArgs(function (string $viewName, array $data) use (&$viewData): bool {
                $this->assertSame('purchase-requests.packet', $viewName);
                $viewData = $data;

                return true;
            })
            ->andReturnSelf();
        $pdf->shouldReceive('setPaper')
            ->once()
            ->with('a4', 'portrait')
            ->andReturnSelf();
        $pdf->shouldReceive('setOption')
            ->once()
            ->andReturnSelf();
        $pdf->shouldReceive('output')
            ->once()
            ->andReturn('%PDF-balanced-signatures');
        $this->app->instance('dompdf.wrapper', $pdf);

        $packetPath = app(GeneratePurchaseRequestPacket::class)->handle($purchaseRequest, force: true);

        $this->assertSame('purchase-request-packets/'.$purchaseRequest->getKey().'.pdf', $packetPath);
        $this->assertSame('%PDF-balanced-signatures', Storage::disk('local')->get($packetPath));
        $this->assertIsArray($viewData);
        $this->assertSame(7, count($viewData['signatures']));
        $this->assertSame('data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/lbilogo_rendered.png'))), $viewData['logoDataUri']);

        $html = view('purchase-requests.packet', $viewData)->render();
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $signatureTables = (new \DOMXPath($document))->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " signature-grid ")]',
        );

        $this->assertSame(1, $signatureTables->length);
        $xpath = new \DOMXPath($document);
        $this->assertSame(7, $xpath->query('./tbody/tr[1]/td', $signatureTables->item(0))->length);
        $this->assertSame(7, $xpath->query('./tbody/tr[2]/td', $signatureTables->item(0))->length);
        $this->assertSame(7, $xpath->query('./tbody/tr[3]/td', $signatureTables->item(0))->length);
        $this->assertStringContainsString('Form Permintaan Dana', $html);
        $this->assertStringContainsString('Dibuat oleh', $html);
        $this->assertStringContainsString('Diperiksa oleh', $html);
        $this->assertStringContainsString('Disetujui oleh', $html);
    }

    public function test_request_detail_renders_the_fund_disbursement_form_layout(): void
    {
        $this->travelTo('2026-11-29 09:15:00');
        $purchaseRequest = $this->approvedPurchaseRequest();
        $purchaseRequest->approvalHistories()->create([
            'round' => 1,
            'stage' => SignaturePosition::PresidentDirectorLbi->value,
            'action' => 'approved',
            'acted_at' => now()->setTime(10, 45, 30),
        ]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->assertSee('Form Permintaan Dana')
            ->assertSee('No. PERDA')
            ->assertSee('29-11-2026 09:15:00')
            ->assertSee('29-11-2026 10:45:30')
            ->assertSee('Dibuat oleh')
            ->assertSee('Disetujui oleh')
            ->assertDontSee('Diperiksa oleh');
    }

    public function test_approved_request_can_rebuild_an_existing_packet_from_the_view_page(): void
    {
        Storage::fake('local');
        $purchaseRequest = $this->approvedPurchaseRequest();
        Storage::disk('local')->put($purchaseRequest->packet_pdf_path, '%PDF-old-layout');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->assertActionVisible('generatePacket');
    }

    public function test_packet_download_is_not_available_to_another_company(): void
    {
        Storage::fake('local');
        $purchaseRequest = $this->approvedPurchaseRequest();
        Storage::disk('local')->put($purchaseRequest->packet_pdf_path, '%PDF-test');
        $otherCompanyEmployee = Employee::factory()->create(['company' => 'lba']);
        $otherCompanyUser = User::factory()->create([
            'employee_id' => $otherCompanyEmployee->id,
            'can_create_pr_lbi' => false,
            'can_sign_pr_lbi' => false,
            'can_create_pr_lba' => true,
            'can_sign_pr_lba' => true,
        ]);

        $this->actingAs($otherCompanyUser)
            ->get(route('purchase-requests.packet', $purchaseRequest))
            ->assertNotFound();
    }

    public function test_packet_download_requires_authentication(): void
    {
        $purchaseRequest = $this->approvedPurchaseRequest();

        $this->get(route('purchase-requests.packet', $purchaseRequest))
            ->assertRedirect(route('filament.dashboard.auth.login'));
    }

    public function test_final_approval_through_edit_page_generates_a_packet(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $image = UploadedFile::fake()->image('signature.png', 20, 20);
        $purchaseRequest = PurchaseRequest::create([
            'title' => 'Final approval via edit',
            'requested_by' => User::factory()->create()->id,
            'company' => 'lbi',
            'division' => 'it',
            'pay_to' => 'Supplier',
            'bank_merchant_name' => 'Bank',
            'account_number' => '123456',
            'status' => PurchaseRequestStatus::PresidentDirectorLbi,
            'user_signature' => $this->signatureDataUri($image->getContent()),
            'approval_steps' => [
                [
                    'stage' => SignaturePosition::User->value,
                    'approver_type' => 'requester',
                    'position' => null,
                    'division' => null,
                    'signer_name' => null,
                ],
                [
                    'stage' => SignaturePosition::PresidentDirectorLbi->value,
                    'approver_type' => 'position',
                    'position' => 'president_director',
                    'division' => null,
                    'company' => 'lbi',
                    'signer_name' => null,
                ],
            ],
        ]);
        $purchaseRequest->items()->create([
            'item_required_name' => 'Office chair',
            'supplier_name' => 'Supplier',
            'unit_price' => 1000000,
            'quantity' => 1,
            'unit' => 'unit',
            'total_cost' => 1000000,
        ]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->fillForm([
                'president_director_lbi_signature' => $this->signatureDataUri($image->getContent()),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $purchaseRequest->refresh();
        $this->assertTrue($purchaseRequest->isFullyApprovedByPresidentDirector());
        Storage::disk('local')->assertExists($purchaseRequest->packet_pdf_path);
    }

    public function test_a_non_president_director_approval_cannot_download_a_packet(): void
    {
        Storage::fake('local');
        $purchaseRequest = $this->approvedPurchaseRequest([
            [
                'stage' => SignaturePosition::User->value,
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            [
                'stage' => SignaturePosition::FinanceSeniorStaffLbi->value,
                'approver_type' => 'position',
                'position' => 'senior_staff',
                'division' => 'finance',
                'company' => 'lbi',
                'signer_name' => null,
            ],
        ]);
        Storage::disk('local')->put($purchaseRequest->packet_pdf_path, '%PDF-test');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('purchase-requests.packet', $purchaseRequest))
            ->assertNotFound();
    }

    public function test_generator_reports_unsupported_attachment_formats(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('purchase-plans/unsupported.txt', 'not an image or PDF');

        $planItem = PurchasePlanItem::factory()->create([
            'attachment' => 'purchase-plans/unsupported.txt',
        ]);
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'purchase_plan_item_id' => $planItem->id,
        ]);
        $purchaseRequest = $this->approvedPurchaseRequest();
        $purchaseRequest->items()->create([
            'item_required_name' => 'Test item',
            'product_comparison_id' => $commercialBidTabulation->id,
            'supplier_name' => 'Supplier A',
            'unit' => 'unit',
            'unit_price' => 1,
            'quantity' => 1,
            'shipping_cost' => 0,
            'tax_amount' => 0,
            'total_cost' => 1,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Jenis lampiran tidak didukung');

        app(GeneratePurchaseRequestPacket::class)->handle($purchaseRequest);
    }

    public function test_packet_places_four_compressed_images_per_f4_page_and_normalizes_landscape_pdfs(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);
        $largeImage = new \Imagick;
        $largeImage->newPseudoImage(1000, 1500, 'plasma:fractal');
        $largeImage->setImageFormat('png');
        $largeImageContents = $largeImage->getImageBlob();
        $purchaseRequest = $this->approvedPurchaseRequest();
        $attachmentPaths = [];

        Storage::disk('local')->put('signatures/requester.png', $imageContents);
        Storage::disk('local')->put('signatures/president.png', $imageContents);

        for ($index = 1; $index <= 5; $index++) {
            $path = 'purchase-request-attachments/'.$purchaseRequest->requested_by.'/evidence-'.$index.'.png';
            Storage::disk('local')->put($path, $index === 1 ? $largeImageContents : $imageContents);
            $attachmentPaths[] = $path;
        }

        $landscapePdf = Pdf::loadHTML('<h1>Landscape attachment evidence</h1>')
            ->setPaper('a4', 'landscape')
            ->output();
        $pdfPath = 'purchase-request-attachments/'.$purchaseRequest->requested_by.'/landscape.pdf';
        Storage::disk('local')->put($pdfPath, $landscapePdf);
        $attachmentPaths = [$pdfPath, ...$attachmentPaths];

        $purchaseRequest->forceFill([
            'user_signature' => 'signatures/requester.png',
            'president_director_lbi_signature' => 'signatures/president.png',
            'attachments' => $attachmentPaths,
        ])->save();

        $packetPath = app(GeneratePurchaseRequestPacket::class)->handle($purchaseRequest);
        $packetContents = Storage::disk('local')->get($packetPath);
        $this->assertLessThan(strlen($largeImageContents), strlen($packetContents));
        $textExtraction = new Process([
            'gs',
            '-q',
            '-dNOPAUSE',
            '-dBATCH',
            '-sDEVICE=txtwrite',
            '-sOutputFile=-',
            Storage::disk('local')->path($packetPath),
        ]);
        $textExtraction->mustRun();
        $packetText = $textExtraction->getOutput();
        $this->assertStringContainsString('Landscape attachment evidence', $packetText);
        $this->assertStringNotContainsString('Daftar Dokumen PDF Terlampir', $packetText);
        $this->assertStringNotContainsString('evidence-1.png', $packetText);

        $mediaBoxExtraction = new Process([
            'gs',
            '-dNODISPLAY',
            '-dNOSAFER',
            '-q',
            '-c',
            '('.Storage::disk('local')->path($packetPath).') (r) file runpdfbegin 1 1 pdfpagecount { dup pdfgetpage /MediaBox get == } for quit',
        ]);
        $mediaBoxExtraction->mustRun();
        $mediaBoxes = array_values(array_filter(
            explode("\n", trim($mediaBoxExtraction->getOutput())),
            static fn (string $mediaBox): bool => str_starts_with($mediaBox, '['),
        ));
        $f4PageTexts = [];

        foreach ($mediaBoxes as $index => $mediaBox) {
            if (! str_contains($mediaBox, '935.43')) {
                continue;
            }

            $pageTextExtraction = new Process([
                'gs',
                '-q',
                '-dNOPAUSE',
                '-dBATCH',
                '-dFirstPage='.($index + 1),
                '-dLastPage='.($index + 1),
                '-sDEVICE=txtwrite',
                '-sOutputFile=-',
                Storage::disk('local')->path($packetPath),
            ]);
            $pageTextExtraction->mustRun();
            $f4PageTexts[] = $pageTextExtraction->getOutput();
        }

        $this->assertSame(3, count(array_filter(
            $mediaBoxes,
            static fn (string $mediaBox): bool => str_contains($mediaBox, '935.43'),
        )));
        $this->assertStringContainsString('Landscape attachment evidence', $f4PageTexts[array_key_last($f4PageTexts)]);
        $this->assertStringNotContainsString(
            'Landscape attachment evidence',
            implode("\n", array_slice($f4PageTexts, 0, -1)),
        );
    }

    public function test_an_approver_cannot_replace_the_requesters_attachments(): void
    {
        Storage::fake('local');

        $purchaseRequest = $this->approvedPurchaseRequest();
        $imagePath = 'purchase-request-attachments/'.$purchaseRequest->requested_by.'/evidence.png';
        $attachmentPath = 'purchase-request-attachments/'.$purchaseRequest->requested_by.'/evidence.pdf';
        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);
        Storage::disk('local')->put($imagePath, $imageContents);
        Storage::disk('local')->put(
            $attachmentPath,
            Pdf::loadHTML('<h1>Existing attachment</h1>')->output(),
        );
        $purchaseRequest->forceFill([
            'attachments' => [$attachmentPath, $imagePath],
            'pay_to' => 'PT Contoh',
            'bank_merchant_name' => 'BCA',
            'account_number' => '123456789',
        ])->save();
        $purchaseRequest->update(['status' => PurchaseRequestStatus::PresidentDirectorLbi]);
        $purchaseRequest->items()->create([
            'item_required_name' => 'Test item',
            'unit_price' => 1,
            'quantity' => 1,
            'shipping_cost' => 0,
            'tax_amount' => 0,
            'total_cost' => 1,
        ]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $page = Livewire::test(EditPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('image_attachments')
            ->assertFormFieldDisabled('pdf_attachments');

        $this->assertSame([$imagePath], array_values($page->get('data.image_attachments')));
        $this->assertSame([$attachmentPath], array_values($page->get('data.pdf_attachments')));

        $page
            ->call('save')
            ->assertHasNoFormErrors()
            ->set('data.pdf_attachments', ['purchase-request-attachments/999/forged.pdf'])
            ->call('save')
            ->assertHasFormErrors(['pdf_attachments']);

        $this->assertSame([$attachmentPath, $imagePath], $purchaseRequest->fresh()->attachments);
        Storage::disk('local')->assertExists($imagePath);
        Storage::disk('local')->assertExists($attachmentPath);
    }

    public function test_signers_can_open_attachment_links_in_a_collapsed_section_below_the_form(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $purchaseRequest = $this->approvedPurchaseRequest();
        $attachmentPath = 'purchase-request-attachments/'.$purchaseRequest->requested_by.'/quotation.pdf';
        $planAttachmentPath = 'purchase-plans/plan-document.pdf';
        $offerAttachmentPath = 'product-comparisons/offer-document.pdf';
        Storage::disk('local')->put(
            $attachmentPath,
            Pdf::loadHTML('<h1>Quotation attachment</h1>')->output(),
        );
        Storage::disk('public')->put($planAttachmentPath, 'Purchase Plan attachment');
        Storage::disk('public')->put($offerAttachmentPath, 'Commercial Bid Tabulation attachment');
        $purchaseRequest->forceFill(['attachments' => [$attachmentPath]])->save();
        $plan = PurchasePlan::factory()->create(['company' => 'lbi']);
        $planItem = PurchasePlanItem::factory()
            ->for($plan)
            ->create([
                'item_name' => 'Workstation',
                'attachment' => $planAttachmentPath,
            ]);
        $commercialBidTabulation = CommercialBidTabulation::factory()->create([
            'company' => 'lbi',
            'purchase_plan_item_id' => $planItem->id,
            'products' => [[
                'product_name' => 'Workstation',
                'supplier_name' => 'Supplier A',
                'unit_price' => 100,
                'is_selected' => true,
                'attachment' => [$offerAttachmentPath],
            ]],
        ]);
        $purchaseRequest->items()->create([
            'item_required_name' => 'Workstation',
            'product_comparison_id' => $commercialBidTabulation->id,
            'supplier_name' => 'Supplier A',
            'unit' => 'unit',
            'unit_price' => 100,
            'quantity' => 1,
            'total_cost' => 100,
        ]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $page = Livewire::test(ViewPurchaseRequest::class, ['record' => $purchaseRequest->getRouteKey()])
            ->assertOk()
            ->assertSee('Link Lampiran')
            ->assertSee('quotation.pdf')
            ->assertSee('plan-document.pdf')
            ->assertSee('offer-document.pdf');

        $this->assertLessThan(
            strpos($page->html(), 'Link Lampiran'),
            strpos($page->html(), 'FORM PENGELUARAN DANA'),
        );
    }

    public function test_attachment_links_reject_paths_not_associated_with_the_request(): void
    {
        $purchaseRequest = $this->approvedPurchaseRequest();

        $this->expectException(AuthorizationException::class);

        $purchaseRequest->attachmentUrl('product-comparisons/unrelated.pdf');
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $approvalSteps
     */
    private function approvedPurchaseRequest(?array $approvalSteps = null): PurchaseRequest
    {
        $requester = User::factory()->create();
        $approvalSteps ??= [
            [
                'stage' => SignaturePosition::User->value,
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            [
                'stage' => SignaturePosition::PresidentDirectorLbi->value,
                'approver_type' => 'position',
                'position' => 'president_director',
                'division' => null,
                'company' => 'lbi',
                'signer_name' => null,
            ],
        ];
        $signatures = [
            'user_signature' => 'requester-signature',
            'president_director_lbi_signature' => 'president-signature',
        ];

        if ($approvalSteps[1]['stage'] === SignaturePosition::FinanceSeniorStaffLbi->value) {
            $signatures = [
                'user_signature' => 'requester-signature',
                'finance_senior_staff_lbi_signature' => 'finance-signature',
            ];
        }

        $purchaseRequest = PurchaseRequest::create([
            'title' => 'Approved request',
            'requested_by' => $requester->id,
            'company' => 'lbi',
            'division' => 'it',
            'status' => PurchaseRequestStatus::Approved,
            'approval_steps' => $approvalSteps,
            ...$signatures,
        ]);
        $purchaseRequest->forceFill([
            'packet_pdf_path' => 'purchase-request-packets/'.$purchaseRequest->getKey().'.pdf',
        ])->save();

        return $purchaseRequest;
    }

    private function signatureDataUri(string $imageContents): string
    {
        return 'data:image/png;base64,'.base64_encode($imageContents);
    }
}
