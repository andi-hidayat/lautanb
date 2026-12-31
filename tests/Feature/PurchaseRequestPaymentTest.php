<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\Pages\ListPaidPurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequestsForPayment;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Filament\Widgets\DashboardStatsWidget;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseRequestPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_queue_shows_only_approved_unpaid_requests_and_paid_archive_shows_paid_requests(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $unpaidRequest = $this->makeRequest('Belum dibayar', 'lbi', PurchaseRequestStatus::Approved);
        $paidRequest = $this->makeRequest('Sudah dibayar', 'lbi', PurchaseRequestStatus::Approved);
        $otherCompanyRequest = $this->makeRequest('Perusahaan lain', 'lba', PurchaseRequestStatus::Approved);
        $rejectedRequest = $this->makeRequest('Ditolak', 'lbi', PurchaseRequestStatus::Rejected);
        $activeRequest = $this->makeRequest('Belum disetujui', 'lbi', PurchaseRequestStatus::LegalLbi);

        $proofPath = 'purchase-request-payment-proofs/'.$paidRequest->getKey().'/proof.pdf';
        Storage::disk('local')->put($proofPath, '%PDF-1.4 proof');
        $paidRequest->payment()->create([
            'paid_at' => '2026-12-30',
            'amount' => '250000.00',
            'payment_method' => 'bank_transfer',
            'proof_path' => $proofPath,
            'recorded_by' => $user->getKey(),
        ]);

        $this->actingAs($user);

        Livewire::test(ListPurchaseRequestsForPayment::class)
            ->assertCanSeeTableRecords([$unpaidRequest])
            ->assertCanNotSeeTableRecords([$paidRequest, $otherCompanyRequest, $rejectedRequest, $activeRequest]);

        Livewire::test(ListPaidPurchaseRequests::class)
            ->assertCanSeeTableRecords([$paidRequest])
            ->assertCanNotSeeTableRecords([$unpaidRequest, $otherCompanyRequest, $rejectedRequest, $activeRequest]);
    }

    public function test_paid_archive_opens_the_payment_proof_in_an_in_page_modal(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $purchaseRequest = $this->makeRequest('PERDA sudah dibayar', 'lbi', PurchaseRequestStatus::Approved);
        $proofPath = 'purchase-request-payment-proofs/'.$purchaseRequest->getKey().'/proof.pdf';
        Storage::disk('local')->put($proofPath, '%PDF-1.4 proof');
        $purchaseRequest->payment()->create([
            'paid_at' => '2026-12-30',
            'amount' => '250000.00',
            'payment_method' => 'bank_transfer',
            'proof_path' => $proofPath,
            'recorded_by' => $user->getKey(),
        ]);
        $this->actingAs($user);

        $page = Livewire::test(ListPaidPurchaseRequests::class)
            ->assertTableActionVisible('viewPaymentProof', $purchaseRequest)
            ->mountTableAction('viewPaymentProof', $purchaseRequest)
            ->assertSet('mountedActions.0.name', 'viewPaymentProof');

        $action = $page->instance()->getMountedAction();
        $this->assertNotNull($action);
        $this->assertTrue($page->instance()->mountedActionShouldOpenModal());
        $this->assertSame('Bukti pembayaran PERDA', $action->getModalHeading());
        $modalContent = $action->getModalContent();
        $this->assertInstanceOf(View::class, $modalContent);
        $renderedModalContent = $modalContent->render();
        $this->assertStringContainsString('<iframe', $renderedModalContent);
        $this->assertStringContainsString('proof.pdf', $renderedModalContent);
        $this->assertStringContainsString('h-[min(80dvh,60rem)]', $renderedModalContent);
    }

    public function test_paid_archive_displays_image_proof_fitted_and_centered_in_modal(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $purchaseRequest = $this->makeRequest('PERDA bukti gambar', 'lbi', PurchaseRequestStatus::Approved);
        $proofPath = 'purchase-request-payment-proofs/'.$purchaseRequest->getKey().'/proof.png';
        Storage::disk('local')->put($proofPath, 'image proof');
        $purchaseRequest->payment()->create([
            'paid_at' => '2026-12-30',
            'amount' => '250000.00',
            'payment_method' => 'bank_transfer',
            'proof_path' => $proofPath,
            'recorded_by' => $user->getKey(),
        ]);
        $this->actingAs($user);

        $page = Livewire::test(ListPaidPurchaseRequests::class)
            ->mountTableAction('viewPaymentProof', $purchaseRequest);
        $action = $page->instance()->getMountedAction();
        $this->assertNotNull($action);
        $modalContent = $action->getModalContent();
        $this->assertInstanceOf(View::class, $modalContent);
        $renderedModalContent = $modalContent->render();
        $this->assertStringContainsString('<img', $renderedModalContent);
        $this->assertStringContainsString('object-contain', $renderedModalContent);
        $this->assertStringContainsString('items-center justify-center', $renderedModalContent);
        $this->assertStringContainsString('proof.png', $renderedModalContent);
    }

    public function test_recording_payment_saves_the_full_amount_and_moves_the_request_to_paid_archive(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $purchaseRequest = $this->makeRequest(
            'PERDA siap dibayar',
            'lbi',
            PurchaseRequestStatus::Approved,
            '250000.00',
        );
        $this->actingAs($user);

        Livewire::test(ListPurchaseRequestsForPayment::class)
            ->callTableAction('recordPayment', $purchaseRequest, data: [
                'paid_at' => '2026-12-31',
                'payment_method' => 'bank_transfer',
                'proof_path' => UploadedFile::fake()->create('bukti.pdf', 1, 'application/pdf'),
            ])
            ->assertHasNoErrors();

        $payment = $purchaseRequest->payment()->firstOrFail();

        $this->assertSame('2026-12-31', $payment->paid_at->toDateString());
        $this->assertSame('250000.00', $payment->amount);
        $this->assertSame('bank_transfer', $payment->payment_method);
        $this->assertSame($user->getKey(), $payment->recorded_by);
        Storage::disk('local')->assertExists($payment->proof_path);

        Livewire::test(ListPurchaseRequestsForPayment::class)
            ->assertCanNotSeeTableRecords([$purchaseRequest]);
        Livewire::test(ListPaidPurchaseRequests::class)
            ->assertCanSeeTableRecords([$purchaseRequest]);
    }

    public function test_payment_cannot_be_recorded_for_a_request_with_no_positive_total(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $purchaseRequest = $this->makeRequest(
            'PERDA tanpa total',
            'lbi',
            PurchaseRequestStatus::Approved,
            null,
        );

        Livewire::test(ListPurchaseRequestsForPayment::class)
            ->assertCanSeeTableRecords([$purchaseRequest])
            ->assertTableActionDisabled('recordPayment', $purchaseRequest);
    }

    public function test_admin_can_see_the_payment_action_for_an_approved_unpaid_request(): void
    {
        $admin = User::factory()->admin()->create();
        $purchaseRequest = $this->makeRequest(
            'PERDA siap dibayar',
            'lbi',
            PurchaseRequestStatus::Approved,
        );
        $this->actingAs($admin);

        Livewire::test(ListPurchaseRequestsForPayment::class)
            ->assertCanSeeTableRecords([$purchaseRequest])
            ->assertTableActionVisible('recordPayment', $purchaseRequest);
    }

    public function test_dashboard_links_to_payment_queue_and_shows_only_accessible_unpaid_perda(): void
    {
        $user = User::factory()->create();
        $unpaidRequest = $this->makeRequest(
            'PERDA LBI belum dibayar',
            'lbi',
            PurchaseRequestStatus::Approved,
            '250000.00',
        );
        $paidRequest = $this->makeRequest(
            'PERDA LBI sudah dibayar',
            'lbi',
            PurchaseRequestStatus::Approved,
            '750000.00',
        );
        $paidRequest->payment()->create([
            'paid_at' => '2026-12-30',
            'amount' => '750000.00',
            'payment_method' => 'bank_transfer',
            'proof_path' => 'purchase-request-payment-proofs/'.$paidRequest->getKey().'/proof.pdf',
            'recorded_by' => $user->getKey(),
        ]);
        $otherCompanyPaidRequest = $this->makeRequest(
            'PERDA LBA tidak dapat diakses',
            'lba',
            PurchaseRequestStatus::Approved,
            '500000.00',
        );
        $otherCompanyPaidRequest->payment()->create([
            'paid_at' => '2026-12-30',
            'amount' => '500000.00',
            'payment_method' => 'bank_transfer',
            'proof_path' => 'purchase-request-payment-proofs/'.$otherCompanyPaidRequest->getKey().'/proof.pdf',
            'recorded_by' => $user->getKey(),
        ]);
        $this->actingAs($user);

        Livewire::test(DashboardStatsWidget::class)
            ->assertSee('PERDA Belum Dibayar')
            ->assertSee('Total: Rp 250.000')
            ->assertSee(PurchaseRequestResource::getUrl('payment-queue'))
            ->assertSee('PERDA Sudah Dibayar')
            ->assertSee('Total: Rp 750.000')
            ->assertSee(PurchaseRequestResource::getUrl('paid'));
    }

    private function makeRequest(
        string $title,
        string $company,
        PurchaseRequestStatus $status,
        ?string $totalCost = '250000.00',
    ): PurchaseRequest {
        return PurchaseRequest::create([
            'title' => $title,
            'company' => $company,
            'status' => $status,
            'approval_round' => 1,
            'total_cost' => $totalCost,
        ]);
    }
}
