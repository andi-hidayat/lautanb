<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\PurchaseRequests\Pages\EditPurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\ListCompletedPurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ViewPurchaseRequest;
use App\Models\Employee;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Filament\Schemas\Components\EmbeddedSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PurchaseRequestResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_creators_only_see_their_own_purchase_requests(): void
    {
        $lbiRequester = User::factory()->create();
        $anotherLbiRequester = User::factory()->create();
        $lbaRequesterEmployee = Employee::factory()->create(['company' => 'lba']);
        $lbaRequester = User::factory()->create([
            'employee_id' => $lbaRequesterEmployee->id,
            'can_create_pr_lba' => true,
            'can_sign_pr_lba' => true,
        ]);
        $lbiRequest = PurchaseRequest::create([
            'title' => 'LBI request',
            'requested_by' => $lbiRequester->id,
            'company' => 'lbi',
        ]);
        $anotherLbiRequest = PurchaseRequest::create([
            'title' => 'Another LBI request',
            'requested_by' => $anotherLbiRequester->id,
            'company' => 'lbi',
        ]);
        $lbaRequest = PurchaseRequest::create([
            'title' => 'LBA request',
            'requested_by' => $lbaRequester->id,
            'company' => 'lba',
        ]);
        $this->actingAs($lbiRequester);

        Livewire::test(ListPurchaseRequests::class)
            ->assertCanSeeTableRecords([$lbiRequest])
            ->assertCanNotSeeTableRecords([$anotherLbiRequest, $lbaRequest]);
    }

    public function test_staff_users_can_see_purchase_requests_for_both_companies(): void
    {
        $adminEmployee = Employee::factory()->create([
            'company' => 'lbi',
            'role' => 'admin',
        ]);
        $admin = User::factory()->create(['employee_id' => $adminEmployee->id]);
        $lbiRequest = PurchaseRequest::create([
            'title' => 'LBI request',
            'company' => 'lbi',
        ]);
        $lbaRequest = PurchaseRequest::create([
            'title' => 'LBA request',
            'company' => 'lba',
        ]);
        $this->actingAs($admin);

        Livewire::test(ListPurchaseRequests::class)
            ->assertCanSeeTableRecords([$lbiRequest, $lbaRequest]);
    }

    public function test_a_fully_approved_and_signed_request_cannot_be_edited(): void
    {
        $requester = User::factory()->create();
        $user = User::factory()->create();
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Selesai',
            'requested_by' => $requester->id,
            'company' => 'lbi',
            'division' => 'it',
            'approval_steps' => [
                [
                    'stage' => 'user',
                    'approver_type' => 'requester',
                    'position' => null,
                    'division' => null,
                    'signer_name' => null,
                ],
                [
                    'stage' => 'president_director.lbi',
                    'approver_type' => 'position',
                    'position' => 'president_director',
                    'division' => null,
                    'company' => 'lbi',
                    'signer_name' => null,
                ],
            ],
            'user_signature' => 'requester-signature',
            'president_director_lbi_signature' => 'director-signature',
            'status' => PurchaseRequestStatus::Approved,
        ]);
        $this->actingAs($user);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('edit');
        Livewire::test(ListPurchaseRequests::class)
            ->assertCanNotSeeTableRecords([$request]);
        Livewire::test(ListCompletedPurchaseRequests::class)
            ->assertCanSeeTableRecords([$request])
            ->assertTableActionHidden('edit', $request);
        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertForbidden();
    }

    public function test_a_request_that_is_not_fully_approved_and_signed_remains_editable(): void
    {
        $requester = User::factory()->create();
        $user = User::factory()->create();
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Belum Selesai',
            'requested_by' => $requester->id,
            'user_signature' => 'requester-signature',
            'finance_senior_staff_lbi_signature' => 'finance-signature',
            'accounting_staff_lbi_signature' => 'accounting-signature',
            'accounting_supervisor_lbi_signature' => 'spv-signature',
            'bod_director_lbi_signature' => null,
            'status' => PurchaseRequestStatus::BodDirectorLbi,
        ]);
        $this->actingAs($user);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('edit');
    }

    public function test_users_without_per_item_account_permission_cannot_change_item_accounts(): void
    {
        $requester = User::factory()->create();
        $request = PurchaseRequest::create([
            'title' => 'Permintaan dengan rekening per item',
            'requested_by' => $requester->id,
            'company' => 'lbi',
            'division' => 'it',
            'account_payment_mode' => 'per_item',
            'status' => PurchaseRequestStatus::LegalLbi,
        ]);
        $item = $request->items()->create([
            'item_required_name' => 'Laptop',
            'unit_price' => 10000000,
            'quantity' => 1,
            'total_cost' => 10000000,
            'pay_to' => 'Supplier Laptop',
            'bank_merchant_name' => 'Bank A',
            'account_number' => '111111',
        ]);
        $this->actingAs($requester);

        $component = Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()]);
        $itemKey = array_key_first($component->get('data.items'));

        $component
            ->set("data.items.{$itemKey}.account_number", '999999')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_request_items', [
            'id' => $item->id,
            'account_number' => '111111',
        ]);
    }

    public function test_the_list_page_does_not_offer_approve_or_delete_actions_to_any_approval_level(): void
    {
        $requester = User::factory()->create();
        $approvalLevels = [
            ['position' => 'senior_staff', 'division' => 'finance', 'stage' => SignaturePosition::FinanceSeniorStaffLbi, 'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi],
            ['position' => 'staff', 'division' => 'accounting', 'stage' => SignaturePosition::AccountingStaffLbi, 'status' => PurchaseRequestStatus::AccountingStaffLbi],
            ['position' => 'supervisor', 'division' => 'accounting', 'stage' => SignaturePosition::AccountingSupervisorLbi, 'status' => PurchaseRequestStatus::AccountingSupervisorLbi],
            ['position' => 'director', 'division' => 'bod', 'stage' => SignaturePosition::PresidentDirectorLbi, 'status' => PurchaseRequestStatus::BodDirectorLbi],
        ];
        PurchaseRequestDocumentSetting::create([
            'company' => 'lbi',
            'division' => 'it',
            'document_number' => 'FRM-LBI-IT',
            'revision_number' => '01',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR/LBI/IT',
            'approval_steps' => array_map(
                static fn (array $approvalLevel): array => [
                    'stage' => $approvalLevel['stage']->value,
                    'approver_type' => 'position',
                    'position' => $approvalLevel['position'],
                    'division' => $approvalLevel['division'],
                    'company' => 'lbi',
                    'signer_name' => null,
                ],
                $approvalLevels,
            ),
        ]);
        $recordsByApprover = [];

        foreach ($approvalLevels as $approvalLevel) {
            $employee = Employee::factory()->create([
                'position' => $approvalLevel['position'],
                'division' => $approvalLevel['division'],
            ]);
            $approver = User::factory()->create(['employee_id' => $employee->id]);
            $request = PurchaseRequest::create([
                'title' => 'Permintaan '.$approvalLevel['position'],
                'requested_by' => $requester->id,
                'status' => $approvalLevel['status'],
            ]);

            $recordsByApprover[] = [$approver, $request];
        }

        foreach ($recordsByApprover as [$approver, $request]) {
            $this->actingAs($approver);

            Livewire::test(ListPurchaseRequests::class)
                ->assertCanSeeTableRecords([$request])
                ->assertTableActionDoesNotExist('approve')
                ->assertTableActionDoesNotExist('reject')
                ->assertTableBulkActionDoesNotExist('delete');
        }
    }

    public function test_the_view_page_renders_each_approval_action_once(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('signatures/finance.png', 'signature-image');
        $requester = User::factory()->create();
        $financeEmployee = Employee::factory()->create([
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $financeUser = User::factory()->create([
            'employee_id' => $financeEmployee->id,
            'signature_path' => 'signatures/finance.png',
        ]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,cmVxdWVzdGVy',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $this->actingAs($financeUser);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->html();

        preg_match_all('/<button\b[^>]*>.*?<\/button>/s', $html, $buttons);
        $buttonLabels = array_map(
            static fn (string $button): string => trim(strip_tags($button)),
            $buttons[0],
        );

        $this->assertSame(1, count(array_filter($buttonLabels, static fn (string $label): bool => $label === 'Tempel Otomatis')));
        $this->assertSame(1, count(array_filter($buttonLabels, static fn (string $label): bool => $label === 'Manual')));
        $this->assertSame(1, count(array_filter($buttonLabels, static fn (string $label): bool => $label === 'Reject')));
    }

    public function test_approvers_can_choose_profile_signature_or_manual_signature_on_the_view_page(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('signatures/finance.png', 'signature-image');
        $requester = User::factory()->create();
        $financeEmployee = Employee::factory()->create([
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $financeUser = User::factory()->create([
            'employee_id' => $financeEmployee->id,
            'signature_path' => 'signatures/finance.png',
        ]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,cmVxdWVzdGVy',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $this->actingAs($financeUser);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSeeInOrder([
                'Form Permintaan Dana',
                'Diperiksa oleh',
                'Tempel Otomatis',
                'Manual',
            ]);
    }

    public function test_view_page_displays_all_request_input_details_in_a_table(): void
    {
        $requesterEmployee = Employee::factory()->create(['name' => 'Pemohon Tabel']);
        $requester = User::factory()->create(['employee_id' => $requesterEmployee->id]);
        $request = PurchaseRequest::create([
            'title' => 'Pembelian Peralatan',
            'requested_by' => $requester->id,
            'purchase_request_number' => 'PR-LBI-2026-001',
            'company' => 'lbi',
            'division' => 'it',
            'purchase_tipe' => 'Operasional',
            'document_number' => 'FRM-IT',
            'revision_number' => '02',
            'issue_date' => '2026-11-01',
            'effective_date' => '2026-11-02',
            'needed_at' => '2026-11-03 14:30:00',
            'pay_to' => 'PT Contoh',
            'bank_merchant_name' => 'Bank Contoh',
            'account_number' => '123456789',
            'total_cost' => 1000000,
            'description' => 'Pembelian untuk kebutuhan operasional.',
            'comment' => 'Mohon diproses sebelum akhir bulan.',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $request->items()->create([
            'item_required_name' => 'Monitor',
            'description' => 'Monitor untuk meja layanan.',
            'unit_price' => 1000000,
            'quantity' => 1,
            'total_cost' => 1000000,
        ]);
        $this->actingAs($requester);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertSee('Form Permintaan Dana')
            ->assertSee('PR-LBI-2026-001')
            ->assertSee('PT Contoh')
            ->assertSee('123456789')
            ->assertSee('Pembelian untuk kebutuhan operasional.')
            ->assertSee('Mohon diproses sebelum akhir bulan.')
            ->assertSee('Monitor untuk meja layanan.')
            ->html();
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $xpath = new \DOMXPath($document);
        $requestNumberRow = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " request-meta ")]/tbody/tr[td[contains(., "No. PERDA")] and td[contains(., "PR-LBI-2026-001")]]',
        );
        $accountCell = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " items-table ")]/tbody/tr[1]/td[contains(concat(" ", normalize-space(@class), " "), " account ")]',
        );
        $commentsTable = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " comments-table ")]',
        );
        $commentRows = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " comments-table ")]/tbody/tr',
        );

        $this->assertSame(1, $requestNumberRow->length);
        $this->assertSame(1, $accountCell->length);
        $accountCellText = preg_replace('/\s+/', ' ', $accountCell->item(0)->textContent);
        $this->assertIsString($accountCellText);
        $this->assertStringContainsString('Pay To: PT Contoh', $accountCellText);
        $this->assertStringContainsString('Bank/Merchant: Bank Contoh', $accountCellText);
        $this->assertStringContainsString('Rekening: 123456789', $accountCellText);
        $this->assertSame(1, $commentsTable->length);
        $this->assertSame(3, $commentRows->length);
        $this->assertStringContainsString('Deskripsi:', $commentRows->item(1)->textContent);
        $this->assertStringContainsString('Comment:', $commentRows->item(2)->textContent);
        $this->assertStringNotContainsString('Pembelian Peralatan', $commentsTable->item(0)->textContent);
    }

    public function test_view_page_offers_collapsible_image_and_rotatable_pdf_previews(): void
    {
        Storage::fake('local');
        $requester = User::factory()->create();
        $imagePaths = [];

        for ($index = 1; $index <= 5; $index++) {
            $imagePath = 'purchase-request-attachments/'.$requester->id.'/evidence-'.$index.'.png';
            Storage::disk('local')->put($imagePath, 'image-data');
            $imagePaths[] = $imagePath;
        }

        $pdfPath = 'purchase-request-attachments/'.$requester->id.'/quote.pdf';
        Storage::disk('local')->put($pdfPath, 'pdf-data');
        $request = PurchaseRequest::create([
            'title' => 'Permintaan dengan lampiran',
            'requested_by' => $requester->id,
            'attachments' => [...$imagePaths, $pdfPath],
        ]);
        $this->actingAs($requester);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertSee('Lihat gambar')
            ->assertSee('evidence-1.png')
            ->assertSee('evidence-5.png')
            ->assertSee('Lihat PDF')
            ->assertSee('Lampiran Gambar')
            ->assertSee('Lampiran Dokumen PDF')
            ->assertSee('Putar ke landscape')
            ->assertSee('pdfViewer')
            ->assertSee('grid-cols-2')
            ->html();

        $this->assertSame(5, substr_count($html, 'data-image-preview'));
        $this->assertStringContainsString('data-pdf-container', $html);

        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);

        $xpath = new \DOMXPath($document);
        $imageSection = $xpath->query('//details[summary[contains(normalize-space(.), "Lampiran Gambar")]]');
        $pdfSection = $xpath->query('//details[summary[contains(normalize-space(.), "Lampiran Dokumen PDF")]]');

        $this->assertNotFalse($imageSection);
        $this->assertNotFalse($pdfSection);
        $this->assertSame(1, $imageSection->length);
        $this->assertSame(1, $pdfSection->length);
    }

    public function test_the_view_page_places_signatures_in_a_full_width_row(): void
    {
        $requester = User::factory()->create();
        $financeEmployee = Employee::factory()->create([
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $financeUser = User::factory()->create([
            'employee_id' => $financeEmployee->id,
        ]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,cmVxdWVzdGVy',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $this->actingAs($financeUser);

        $page = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk();
        $signatureForm = $page->instance()->getSchema('infolist')->getComponent(
            fn ($component): bool => $component instanceof EmbeddedSchema && $component->getName() === 'form',
        );

        $this->assertInstanceOf(EmbeddedSchema::class, $signatureForm);
        $this->assertSame('full', $signatureForm->getColumnSpan('default'));
    }

    public function test_the_view_page_saves_the_inline_signature_when_approving(): void
    {
        $requester = User::factory()->create();
        $financeEmployee = Employee::factory()->create([
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $financeUser = User::factory()->create([
            'employee_id' => $financeEmployee->id,
        ]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,cmVxdWVzdGVy',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $signature = 'data:image/png;base64,Zm9vLWZpbmFuY2Utc2lnbmF0dXJl';
        $this->actingAs($financeUser);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->set('data.finance_senior_staff_lbi_signature', $signature)
            ->call('approve')
            ->assertHasNoErrors();

        $request->refresh();

        $this->assertSame($signature, $request->finance_senior_staff_lbi_signature);
        $this->assertSame(PurchaseRequestStatus::AccountingStaffLbi, $request->status);
    }

    public function test_the_view_page_enables_the_inline_signature_for_each_approval_level_through_director(): void
    {
        $requester = User::factory()->create();
        $approvalLevels = [
            [
                'position' => 'senior_staff',
                'division' => 'finance',
                'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
                'field' => 'finance_senior_staff_lbi_signature',
                'signatures' => ['user_signature' => 'requester-signature'],
            ],
            [
                'position' => 'staff',
                'division' => 'accounting',
                'status' => PurchaseRequestStatus::AccountingStaffLbi,
                'field' => 'accounting_staff_lbi_signature',
                'signatures' => [
                    'user_signature' => 'requester-signature',
                    'finance_senior_staff_lbi_signature' => 'finance-signature',
                ],
            ],
            [
                'position' => 'supervisor',
                'division' => 'accounting',
                'status' => PurchaseRequestStatus::AccountingSupervisorLbi,
                'field' => 'accounting_supervisor_lbi_signature',
                'signatures' => [
                    'user_signature' => 'requester-signature',
                    'finance_senior_staff_lbi_signature' => 'finance-signature',
                    'accounting_staff_lbi_signature' => 'accounting-signature',
                ],
            ],
            [
                'position' => 'director',
                'division' => 'bod',
                'status' => PurchaseRequestStatus::BodDirectorLbi,
                'field' => 'bod_director_lbi_signature',
                'signatures' => [
                    'user_signature' => 'requester-signature',
                    'finance_senior_staff_lbi_signature' => 'finance-signature',
                    'accounting_staff_lbi_signature' => 'accounting-signature',
                    'accounting_supervisor_lbi_signature' => 'spv-signature',
                ],
            ],
        ];

        foreach ($approvalLevels as $approvalLevel) {
            $employee = Employee::factory()->create([
                'position' => $approvalLevel['position'],
                'division' => $approvalLevel['division'],
            ]);
            $approver = User::factory()->create(['employee_id' => $employee->id]);
            $request = PurchaseRequest::create([
                'title' => 'Permintaan '.$approvalLevel['position'],
                'requested_by' => $requester->id,
                'status' => $approvalLevel['status'],
                ...$approvalLevel['signatures'],
            ]);
            $this->actingAs($approver);

            Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
                ->assertOk()
                ->assertFormFieldEnabled($approvalLevel['field'], 'form')
                ->assertSee('Tempel Otomatis')
                ->assertSee('Manual');
        }
    }

    public function test_the_edit_page_keeps_the_rejection_icon_at_a_fixed_size(): void
    {
        $requester = User::factory()->create();
        $financeEmployee = Employee::factory()->create([
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $financeUser = User::factory()->create([
            'employee_id' => $financeEmployee->id,
        ]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,cmVxdWVzdGVy',
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $request->reject($financeUser, 'Mohon lengkapi dokumen pendukung.');
        $this->actingAs($requester);

        Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSee('width="20" height="20"', escape: false);
    }

    public function test_the_view_page_places_the_finance_signature_under_the_finance_label(): void
    {
        $requester = User::factory()->create();
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'user_signature' => 'data:image/png;base64,dXNlci1zaWduYXR1cmU=',
            'finance_senior_staff_lbi_signature' => 'data:image/png;base64,Zm9vLWZpbmFuY2Utc2lnbmF0dXJl',
            'status' => PurchaseRequestStatus::AccountingStaffLbi,
        ]);
        $this->actingAs($requester);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSeeInOrder([
                'src="data:image/png;base64,Zm9vLWZpbmFuY2Utc2lnbmF0dXJl"',
                'Senior Staff Finance (LBI)',
                'Accounting Staff (LBI)',
            ], escape: false);
    }

    public function test_sequential_approvals_keep_previous_signatures_visible_and_show_the_requester_as_submitted_by(): void
    {
        $requester = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Andi Hidayat',
                'company' => 'lbi',
                'division' => 'it',
                'position' => 'staff',
            ])->id,
        ]);
        $accountingStaff = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Accounting Staff',
                'company' => 'lbi',
                'division' => 'accounting',
                'position' => 'staff',
            ])->id,
        ]);
        $financeSeniorStaff = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Finance Senior Staff',
                'company' => 'lbi',
                'division' => 'finance',
                'position' => 'senior_staff',
            ])->id,
        ]);
        $accountingSupervisor = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Accounting Supervisor',
                'company' => 'lbi',
                'division' => 'accounting',
                'position' => 'supervisor',
            ])->id,
        ]);
        $presidentDirector = User::factory()->create([
            'employee_id' => Employee::factory()->create([
                'name' => 'Kabal',
                'company' => 'lbi',
                'position' => 'president_director',
            ])->id,
        ]);
        $requesterSignature = 'data:image/png;base64,c2lnbmVyLXVzZXI=';
        $approvalSteps = [
            [
                'stage' => SignaturePosition::User->value,
                'approver_type' => 'requester',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            [
                'stage' => SignaturePosition::AccountingStaffLbi->value,
                'approver_type' => 'position',
                'position' => 'staff',
                'division' => 'accounting',
                'company' => 'lbi',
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
            [
                'stage' => SignaturePosition::AccountingSupervisorLbi->value,
                'approver_type' => 'position',
                'position' => 'supervisor',
                'division' => 'accounting',
                'company' => 'lbi',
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
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Sequential Approval',
            'requested_by' => $requester->id,
            'company' => 'lbi',
            'division' => 'it',
            'approval_flow' => 'lbi',
            'approval_steps' => $approvalSteps,
            'status' => PurchaseRequestStatus::AccountingStaffLbi,
            'user_signature' => $requesterSignature,
        ]);
        $approvals = [
            [$accountingStaff, SignaturePosition::AccountingStaffLbi, 'data:image/png;base64,YWNjb3VudGluZw=='],
            [$financeSeniorStaff, SignaturePosition::FinanceSeniorStaffLbi, 'data:image/png;base64,ZmluYW5jZQ=='],
            [$accountingSupervisor, SignaturePosition::AccountingSupervisorLbi, 'data:image/png;base64,c3VwZXJ2aXNvcg=='],
        ];

        foreach ($approvals as [$approver, $position, $signature]) {
            $this->actingAs($approver);

            Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
                ->set('data.'.$position->signatureField(), $signature)
                ->call('approve')
                ->assertHasNoErrors();

            $this->assertDatabaseHas('purchase_requests', [
                'id' => $request->id,
                $position->signatureField() => $signature,
            ]);
        }

        $this->actingAs($presidentDirector);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->html();
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $xpath = new \DOMXPath($document);
        $signerNames = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " signature-pad-signer-name ")]',
        );
        $this->assertSame('Andi Hidayat', trim($signerNames->item(0)?->textContent ?? ''));

        $signatureCells = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " signature-grid ")]/tbody/tr[1]/td',
        );
        $this->assertSame(5, $signatureCells->length);
        $expectedSignatures = [
            $requesterSignature,
            $approvals[0][2],
            $approvals[1][2],
            $approvals[2][2],
            null,
        ];

        foreach ($expectedSignatures as $index => $expectedSignature) {
            $signatureImage = $xpath->query('.//img', $signatureCells->item($index))->item(0);
            $this->assertSame($expectedSignature, $signatureImage?->getAttribute('src'));
        }
    }

    public function test_the_view_page_displays_each_signers_name_below_their_signature(): void
    {
        $signers = [
            ['name' => 'Pemohon Contoh', 'position' => 'staff', 'division' => 'sales'],
            ['name' => 'Finance Penandatangan', 'position' => 'senior_staff', 'division' => 'finance'],
            ['name' => 'Accounting Penandatangan', 'position' => 'staff', 'division' => 'accounting'],
            ['name' => 'SPV Penandatangan', 'position' => 'supervisor', 'division' => 'accounting'],
            ['name' => 'Direktur Penandatangan', 'position' => 'director', 'division' => 'bod'],
        ];
        $users = [];

        foreach ($signers as $signer) {
            $employee = Employee::factory()->create([
                'name' => $signer['name'],
                'position' => $signer['position'],
                'division' => $signer['division'],
            ]);
            $users[] = User::factory()->create(['employee_id' => $employee->id]);
        }

        $signatures = [
            'user_signature' => 'data:image/png;base64,c2lnbmVyLXVzZXI=',
            'finance_senior_staff_lbi_signature' => 'data:image/png;base64,c2lnbmVyLWZpbmFuY2U=',
            'accounting_staff_lbi_signature' => 'data:image/png;base64,c2lnbmVyLWFjY291bnRpbmc=',
            'accounting_supervisor_lbi_signature' => 'data:image/png;base64,c2lnbmVyLXNwdg==',
            'bod_director_lbi_signature' => 'data:image/png;base64,c2lnbmVyLWRpcmVjdG9y',
        ];
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Selesai',
            'requested_by' => $users[0]->id,
            'status' => PurchaseRequestStatus::Approved,
            ...$signatures,
        ]);

        $stages = [
            'finance.senior_staff.lbi',
            'accounting.staff.lbi',
            'accounting.supervisor.lbi',
            'bod.director.lbi',
        ];
        $signatureValues = array_values($signatures);

        foreach ($stages as $index => $stage) {
            $request->approvalHistories()->create([
                'round' => 1,
                'stage' => $stage,
                'action' => 'approved',
                'actor_id' => $users[$index + 1]->id,
                'signature' => $signatureValues[$index + 1],
                'acted_at' => now(),
            ]);
        }

        $this->actingAs($users[0]);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertSeeInOrder([
                'Pemohon Contoh',
                'Finance Penandatangan',
                'Accounting Penandatangan',
                'SPV Penandatangan',
                'Direktur Penandatangan',
            ])
            ->html();

        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $xpath = new \DOMXPath($document);
        $signatureCells = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " signature-grid ")]/tbody/tr[1]/td',
        );
        $signatureNameCells = $xpath->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " signature-grid ")]/tbody/tr[2]/td',
        );

        $this->assertSame(5, $signatureCells->length);
        $this->assertSame(5, $signatureNameCells->length);

        foreach ($signers as $index => $signer) {
            $signatureCell = $signatureCells->item($index);
            $signatureNameCell = $signatureNameCells->item($index);
            $this->assertStringContainsString($signer['name'], $signatureNameCell->textContent);
            $this->assertSame(
                array_values($signatures)[$index],
                $xpath->query('.//img', $signatureCell)->item(0)?->getAttribute('src'),
            );
        }
    }

    public function test_all_five_signature_columns_remain_visible_when_the_requester_is_accounting_staff(): void
    {
        $requesterEmployee = Employee::factory()->create([
            'name' => 'Pemohon Accounting',
            'position' => 'staff',
            'division' => 'accounting',
        ]);
        $requester = User::factory()->create(['employee_id' => $requesterEmployee->id]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Accounting',
            'requested_by' => $requester->id,
            'status' => PurchaseRequestStatus::Approved,
        ]);
        $this->actingAs($requester);

        $html = Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertSeeInOrder([
                'Dibuat oleh',
                'Diperiksa oleh',
                'Disetujui oleh',
            ])
            ->html();

        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $signatureColumns = (new \DOMXPath($document))->query(
            '//table[contains(concat(" ", normalize-space(@class), " "), " signature-grid ")]/tbody/tr[1]/td',
        );

        $this->assertSame(5, $signatureColumns->length);
    }

    public function test_all_five_signature_pads_are_visible_and_aligned_when_editing_a_request_from_accounting_staff(): void
    {
        $requesterEmployee = Employee::factory()->create([
            'position' => 'staff',
            'division' => 'accounting',
        ]);
        $requester = User::factory()->create(['employee_id' => $requesterEmployee->id]);
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Accounting',
            'requested_by' => $requester->id,
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $this->actingAs($requester);

        $page = Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertFormFieldVisible('user_signature')
            ->assertFormFieldVisible('finance_senior_staff_lbi_signature')
            ->assertFormFieldVisible('accounting_staff_lbi_signature')
            ->assertFormFieldVisible('accounting_supervisor_lbi_signature')
            ->assertFormFieldVisible('president_director_lbi_signature');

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
        $renderedGrid = $xpath->query(
            '//div[contains(concat(" ", normalize-space(@class), " "), " purchase-request-signatures-row ") and @data-signature-count="5"][.//canvas[@aria-label="finance.senior_staff.lbi"]]',
        )->item(0);

        $this->assertNotNull($renderedGrid);

        $visibleSignaturePads = $xpath->query('.//canvas[@role="img"]', $renderedGrid);

        $this->assertSame(5, $visibleSignaturePads->length);
    }

    #[DataProvider('signatureGridCases')]
    public function test_signature_pads_are_balanced_across_rows_for_four_to_eight_signers(int $signerCount, array $expectedRowSizes): void
    {
        $requesterEmployee = Employee::factory()->create([
            'position' => 'staff',
            'division' => 'accounting',
        ]);
        $requester = User::factory()->create(['employee_id' => $requesterEmployee->id]);
        $approvalSteps = array_map(
            static fn (SignaturePosition $position): array => [
                'stage' => $position->value,
                'approver_type' => $position === SignaturePosition::User ? 'requester' : 'position',
                'position' => null,
                'division' => null,
                'signer_name' => null,
            ],
            array_slice(SignaturePosition::cases(), 0, $signerCount),
        );
        $request = PurchaseRequest::create([
            'title' => 'Permintaan dengan Banyak Penandatangan',
            'requested_by' => $requester->id,
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
            'approval_steps' => $approvalSteps,
        ]);
        $this->actingAs($requester);

        $html = Livewire::test(EditPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->html();
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $rows = (new \DOMXPath($document))->query(
            '//div[contains(concat(" ", normalize-space(@class), " "), " purchase-request-signatures-row ")]',
        );
        $actualRowSizes = [];

        foreach ($rows as $row) {
            $actualRowSizes[] = (int) $row->getAttribute('data-signature-count');
        }

        $this->assertSame($expectedRowSizes, $actualRowSizes);
    }

    public static function signatureGridCases(): array
    {
        return [
            'four signatures stay on one row' => [4, [4]],
            'five signatures stay on one row' => [5, [5]],
            'six signatures split evenly' => [6, [3, 3]],
            'seven signatures stay balanced' => [7, [4, 3]],
            'eight signatures split evenly' => [8, [4, 4]],
        ];
    }

    public function test_the_approval_history_shows_comments_without_rendering_saved_signatures(): void
    {
        $requester = User::factory()->create();
        $request = PurchaseRequest::create([
            'title' => 'Permintaan Laptop Baru',
            'requested_by' => $requester->id,
            'status' => PurchaseRequestStatus::FinanceSeniorStaffLbi,
        ]);
        $historySignature = 'data:image/png;base64,aGlzdG9yeS1zaWduYXR1cmUtZXhjbHVkZWQ=';
        $request->approvalHistories()->create([
            'round' => 1,
            'stage' => 'finance',
            'action' => 'rejected',
            'actor_id' => $requester->id,
            'signature' => $historySignature,
            'comments' => 'Mohon lampirkan dokumen pendukung.',
            'acted_at' => now(),
        ]);
        $this->actingAs($requester);

        Livewire::test(ViewPurchaseRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSee('Riwayat Persetujuan & Revisi')
            ->assertSee('Mohon lampirkan dokumen pendukung.')
            ->assertDontSee('src="'.$historySignature.'"', escape: false)
            ->assertDontSee('Tanda tangan', escape: false);
    }
}
