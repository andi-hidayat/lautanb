<?php

namespace Tests\Feature;

use App\Actions\ShipCertificates\SubmitShipCertificateFundingRequest;
use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\ShipCertificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShipCertificateFundingRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificate_needs_funding_when_it_expires_within_one_month(): void
    {
        Carbon::setTestNow('2026-12-30');

        $certificate = ShipCertificate::factory()->create([
            'expires_at' => '2027-01-29',
        ]);

        $this->assertTrue($certificate->isExpiringSoon());
        $this->assertTrue($certificate->needsFundingRequest());

        Carbon::setTestNow();
    }

    public function test_funding_request_creates_a_purchase_request_and_links_the_certificate(): void
    {
        Carbon::setTestNow('2026-12-30');

        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
        ]);
        $creator = User::factory()->for($employee)->create([
            'can_create_pr_lbi' => true,
        ]);

        PurchaseRequestDocumentSetting::query()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'document_number' => 'DOC-001',
            'revision_number' => '0',
            'effective_date' => '2026-01-01',
            'number_prefix' => 'PR-LBI-FIN',
            'next_number' => 1,
            'sequence_year' => 2026,
        ]);

        $certificate = ShipCertificate::factory()->create([
            'company' => 'lbi',
            'ship_name' => 'MV Lautan',
            'ship_type' => 'Cargo',
            'certificate_cost' => 1250000,
            'expires_at' => '2027-01-20',
            'created_by' => $creator->id,
        ]);

        $purchaseRequest = app(SubmitShipCertificateFundingRequest::class)
            ->handle($certificate, $creator);

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'title' => 'Perpanjangan Sertifikat Kapal MV Lautan',
            'total_cost' => 1250000,
        ]);
        $this->assertDatabaseHas('purchase_request_items', [
            'purchase_request_id' => $purchaseRequest->id,
            'item_required_name' => 'Perpanjangan Sertifikat Cargo',
            'total_cost' => 1250000,
        ]);
        $this->assertSame($purchaseRequest->id, $certificate->fresh()->purchase_request_id);

        Carbon::setTestNow();
    }
}
