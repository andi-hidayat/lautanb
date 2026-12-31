<?php

namespace App\Actions\ShipCertificates;

use App\Actions\PurchaseRequests\IssuePurchaseRequestDocument;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Models\PurchaseRequest;
use App\Models\ShipCertificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitShipCertificateFundingRequest
{
    public function handle(ShipCertificate $certificate, User $creator): PurchaseRequest
    {
        return DB::transaction(function () use ($certificate, $creator): PurchaseRequest {
            $certificate = ShipCertificate::query()
                ->whereKey($certificate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($certificate->purchase_request_id !== null) {
                throw ValidationException::withMessages([
                    'certificate' => 'Permintaan dana untuk sertifikat ini sudah diajukan.',
                ]);
            }

            if (! $certificate->needsFundingRequest()) {
                throw ValidationException::withMessages([
                    'certificate' => 'Pengajuan dana hanya tersedia saat sertifikat akan atau sudah kadaluarsa.',
                ]);
            }

            $company = $certificate->company;
            $division = $creator->employee?->division;

            $documentMetadata = app(IssuePurchaseRequestDocument::class)
                ->forCreator($creator, $company, $division);

            $approvalSteps = $documentMetadata['approval_steps'];
            $firstApprovalStage = $approvalSteps[1]['stage'] ?? null;
            $firstApprovalPosition = SignaturePosition::tryFrom((string) $firstApprovalStage);
            $firstApprovalStatus = $firstApprovalPosition === null
                ? null
                : PurchaseRequestStatus::forSignaturePosition($firstApprovalPosition);

            if ($firstApprovalStatus === null) {
                throw ValidationException::withMessages([
                    'certificate' => 'Tahap persetujuan pertama belum dikonfigurasi dengan benar.',
                ]);
            }

            $purchaseRequest = PurchaseRequest::query()->create([
                ...$documentMetadata,
                'title' => 'Perpanjangan Sertifikat Kapal '.$certificate->ship_name,
                'description' => 'Perpanjangan '.$certificate->ship_type.' atas nama '.$certificate->ship_name,
                'needed_at' => $certificate->expires_at,
                'purchase_tipe' => 'certificate_renewal',
                'account_payment_mode' => 'single',
                'status' => $firstApprovalStatus,
                'approval_flow' => $company === 'lba' ? 'lba' : 'lbi',
                'total_cost' => $certificate->certificate_cost,
                'attachments' => [],
            ]);

            $purchaseRequest->items()->create([
                'item_required_name' => 'Perpanjangan Sertifikat '.$certificate->ship_type,
                'description' => 'Perpanjangan sertifikat '.$certificate->ship_name,
                'unit' => 'paket',
                'unit_price' => $certificate->certificate_cost,
                'quantity' => 1,
                'total_cost' => $certificate->certificate_cost,
            ]);

            $certificate->update([
                'purchase_request_id' => $purchaseRequest->getKey(),
            ]);

            return $purchaseRequest;
        }, attempts: 3);
    }
}
