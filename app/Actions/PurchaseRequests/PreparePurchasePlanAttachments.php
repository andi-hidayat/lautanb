<?php

namespace App\Actions\PurchaseRequests;

use App\Actions\PurchasePlans\RenderPurchasePlanPdf;
use App\Models\PurchasePlan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PreparePurchasePlanAttachments
{
    public function __construct(private RenderPurchasePlanPdf $renderPurchasePlanPdf) {}

    /**
     * Store selected Purchase Orders or Service Orders and their PDF attachments with the request.
     *
     * @return array<int, string>
     */
    public function handle(User $creator, string $company, mixed $purchasePlanIds): array
    {
        if ($purchasePlanIds === null || $purchasePlanIds === []) {
            return [];
        }

        if (! $creator->canCreatePurchaseRequestsFor($company)) {
            throw new AuthorizationException('Anda tidak dapat melampirkan PO/SO untuk perusahaan ini.');
        }

        if (! is_array($purchasePlanIds)) {
            throw ValidationException::withMessages([
                'purchase_plan_ids' => 'Pilih PO/SO yang valid dan dibuat oleh akun Anda untuk dilampirkan.',
            ]);
        }

        $planIds = [];

        foreach ($purchasePlanIds as $planId) {
            if (
                (! is_int($planId) && (! is_string($planId) || ! ctype_digit($planId)))
                || (int) $planId < 1
            ) {
                throw ValidationException::withMessages([
                    'purchase_plan_ids' => 'Pilih PO/SO yang valid dan dibuat oleh akun Anda untuk dilampirkan.',
                ]);
            }

            $planIds[] = (int) $planId;
        }

        $planIds = array_values(array_unique($planIds));

        if ($planIds === []) {
            return [];
        }

        $purchasePlans = PurchasePlan::query()
            ->where('company', $company)
            ->where('created_by', $creator->getKey())
            ->whereIn('document_type', ['purchase_order', 'service_order'])
            ->whereIn('id', $planIds)
            ->with(['items', 'presidentDirectorSignedBy'])
            ->get()
            ->keyBy(fn (PurchasePlan $purchasePlan): int => (int) $purchasePlan->getKey());

        if ($purchasePlans->count() !== count($planIds)) {
            throw ValidationException::withMessages([
                'purchase_plan_ids' => 'PO/SO yang dipilih harus dibuat oleh akun Anda dan berasal dari perusahaan permintaan.',
            ]);
        }

        $storage = Storage::disk('local');
        $attachmentPaths = [];

        foreach ($planIds as $planId) {
            $purchasePlan = $purchasePlans->get($planId);

            if (! $purchasePlan instanceof PurchasePlan) {
                throw new RuntimeException('PO yang dipilih tidak dapat dimuat.');
            }

            $directory = 'purchase-request-attachments/'.$creator->getKey()
                .'/purchase-orders/'.$purchasePlan->getKey().'-'.Str::uuid();
            $orderNumber = Str::slug(str_replace('/', '-', (string) $purchasePlan->order_number)) ?: 'purchase-order';
            $documentType = $purchasePlan->document_type === 'service_order' ? 'service-order' : 'purchase-order';
            $documentPath = $directory.'/'.$documentType.'-'.$purchasePlan->getKey().'-'.$orderNumber.'.pdf';
            $document = $this->renderPurchasePlanPdf->handle($purchasePlan);

            if (! $storage->put($documentPath, $document)) {
                throw new RuntimeException('Dokumen '.$documentType.' '.$purchasePlan->order_number.' tidak dapat disimpan.');
            }

            $attachmentPaths[] = $documentPath;

            foreach ($purchasePlan->items as $item) {
                $pdfAttachments = $item->pdf_attachments;

                if (! is_array($pdfAttachments)) {
                    throw new RuntimeException('Daftar PDF lampiran pada '.$documentType.' '.$purchasePlan->order_number.' tidak valid.');
                }

                foreach (array_values($pdfAttachments) as $index => $sourcePath) {
                    if (! is_string($sourcePath) || blank($sourcePath)) {
                        throw new RuntimeException('Path PDF lampiran pada '.$documentType.' '.$purchasePlan->order_number.' tidak valid.');
                    }

                    if (
                        ! str_starts_with($sourcePath, 'purchase-plan-item-attachments/')
                        || str_starts_with($sourcePath, '/')
                        || str_contains($sourcePath, '..')
                        || str_contains($sourcePath, '\\')
                        || ! $storage->exists($sourcePath)
                    ) {
                        throw new RuntimeException('PDF lampiran PO tidak ditemukan: '.basename($sourcePath).'.');
                    }

                    $contents = $storage->get($sourcePath);
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

                    if ($mimeType !== 'application/pdf') {
                        throw new RuntimeException('File lampiran PO bukan PDF: '.basename($sourcePath).'.');
                    }

                    $attachmentName = Str::slug(pathinfo($sourcePath, PATHINFO_FILENAME)) ?: 'attachment';
                    $copyPath = $directory.'/'.$documentType.'-'.$purchasePlan->getKey()
                        .'-attachment-'.($index + 1).'-'.$attachmentName.'.pdf';

                    if (! $storage->put($copyPath, $contents)) {
                        throw new RuntimeException('PDF lampiran '.$documentType.' tidak dapat disimpan: '.basename($sourcePath).'.');
                    }

                    $attachmentPaths[] = $copyPath;
                }
            }
        }

        return $attachmentPaths;
    }
}
