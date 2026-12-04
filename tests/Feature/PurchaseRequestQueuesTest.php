<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\Pages\ListCompletedPurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ListOverduePurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequests;
use App\Models\PurchaseRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseRequestQueuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_list_excludes_approved_and_rejected_requests(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $activeRequest = $this->makeRequest('Active request', 'lbi', PurchaseRequestStatus::LegalLbi);
        $approvedRequest = $this->makeRequest('Approved request', 'lbi', PurchaseRequestStatus::Approved);
        $rejectedRequest = $this->makeRequest('Rejected request', 'lba', PurchaseRequestStatus::Rejected);

        Livewire::test(ListPurchaseRequests::class)
            ->assertCanSeeTableRecords([$activeRequest])
            ->assertCanNotSeeTableRecords([$approvedRequest, $rejectedRequest]);
    }

    public function test_overdue_director_list_uses_time_entered_at_final_approval_and_company_tabs(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $oldLbiRequest = $this->makeRequest('Old LBI request', 'lbi', PurchaseRequestStatus::PresidentDirectorLbi);
        $this->recordPreviousApproval($oldLbiRequest, now()->subDays(8));

        $oldLbaRequest = $this->makeRequest('Old LBA request', 'lba', PurchaseRequestStatus::PresidentDirectorLba);
        $this->recordPreviousApproval($oldLbaRequest, now()->subDays(8));

        $legacyOldRequest = $this->makeRequest('Legacy old request', 'lbi', PurchaseRequestStatus::PresidentDirectorLbi);
        $legacyOldRequest->forceFill([
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
        ])->saveQuietly();

        $sevenDaysRequest = $this->makeRequest('Seven days request', 'lbi', PurchaseRequestStatus::PresidentDirectorLbi);
        $this->recordPreviousApproval($sevenDaysRequest, now()->subDays(7));

        $recentRequest = $this->makeRequest('Recent request', 'lbi', PurchaseRequestStatus::PresidentDirectorLbi);
        $this->recordPreviousApproval($recentRequest, now()->subDays(6));

        $otherStageRequest = $this->makeRequest('Other stage request', 'lbi', PurchaseRequestStatus::LegalLbi);
        $this->recordPreviousApproval($otherStageRequest, now()->subDays(8));

        $mismatchedCompanyRequest = $this->makeRequest('Mismatched company request', 'lba', PurchaseRequestStatus::PresidentDirectorLbi);
        $this->recordPreviousApproval($mismatchedCompanyRequest, now()->subDays(8));

        Livewire::test(ListOverduePurchaseRequests::class)
            ->assertCanSeeTableRecords([$oldLbiRequest, $oldLbaRequest, $legacyOldRequest])
            ->assertCanNotSeeTableRecords([$sevenDaysRequest, $recentRequest, $otherStageRequest, $mismatchedCompanyRequest])
            ->set('activeTab', 'lba')
            ->assertCanSeeTableRecords([$oldLbaRequest])
            ->assertCanNotSeeTableRecords([$oldLbiRequest]);
    }

    public function test_completed_archive_separates_status_and_lba_lbi(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $approvedLbiRequest = $this->makeRequest('Approved LBI request', 'lbi', PurchaseRequestStatus::Approved);
        $rejectedLbaRequest = $this->makeRequest('Rejected LBA request', 'lba', PurchaseRequestStatus::Rejected);
        $activeRequest = $this->makeRequest('Active request', 'lbi', PurchaseRequestStatus::LegalLbi);

        $archivePage = Livewire::test(ListCompletedPurchaseRequests::class)
            ->assertCanSeeTableRecords([$approvedLbiRequest, $rejectedLbaRequest])
            ->assertCanNotSeeTableRecords([$activeRequest]);

        $archiveHtml = $archivePage->html();
        $this->assertStringContainsString('purchase-request-archive-table', $archiveHtml);
        $this->assertStringNotContainsString('fi-ta-table-stacked-on-mobile', $archiveHtml);
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);

        try {
            $htmlWasLoaded = $document->loadHTML($archiveHtml);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }

        $this->assertTrue($htmlWasLoaded);
        $xpath = new \DOMXPath($document);
        $scrollableArchiveTables = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " purchase-request-archive-table ")]//div[contains(concat(" ", normalize-space(@class), " "), " fi-ta-content-ctn ")]',
        );
        $this->assertSame(1, $scrollableArchiveTables->length);

        $archivePage->set('activeTab', 'lbi_approved')
            ->assertCanSeeTableRecords([$approvedLbiRequest])
            ->assertCanNotSeeTableRecords([$rejectedLbaRequest, $activeRequest])
            ->set('activeTab', 'lba_rejected')
            ->assertCanSeeTableRecords([$rejectedLbaRequest])
            ->assertCanNotSeeTableRecords([$approvedLbiRequest, $activeRequest]);
    }

    private function makeRequest(
        string $title,
        string $company,
        PurchaseRequestStatus $status,
    ): PurchaseRequest {
        return PurchaseRequest::create([
            'title' => $title,
            'company' => $company,
            'status' => $status,
            'approval_round' => 1,
        ]);
    }

    private function recordPreviousApproval(PurchaseRequest $purchaseRequest, CarbonInterface $actedAt): void
    {
        $purchaseRequest->approvalHistories()->create([
            'round' => $purchaseRequest->approval_round,
            'stage' => 'previous-stage',
            'action' => 'approved',
            'acted_at' => $actedAt,
        ]);
    }
}
