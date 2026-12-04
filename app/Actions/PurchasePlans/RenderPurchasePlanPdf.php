<?php

namespace App\Actions\PurchasePlans;

use App\Models\PurchasePlan;
use App\Services\Pdf\PdfAttachmentAssembler;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RenderPurchasePlanPdf
{
    public function __construct(private PdfAttachmentAssembler $pdfAttachmentAssembler) {}

    /**
     * Render a Purchase Order or Service Order document as a PDF.
     */
    public function handle(PurchasePlan $purchasePlan): string
    {
        $purchasePlan->loadMissing('items');
        $attachments = $this->collectAttachments($purchasePlan);
        $logoContents = file_get_contents(public_path('images/lbilogo_rendered.png'));

        if (! is_string($logoContents)) {
            throw new RuntimeException('Logo perusahaan tidak dapat dibaca untuk PDF Order Plan.');
        }

        $purchasePlanPdf = PdfFacade::loadView('purchase-plans.purchase-order-pdf', [
            'plan' => $purchasePlan,
            'logoDataUri' => 'data:image/png;base64,'.base64_encode($logoContents),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
            ])
            ->output();

        return $this->pdfAttachmentAssembler->append(
            $purchasePlanPdf,
            $attachments['images'],
            $attachments['pdfs'],
        );
    }

    /**
     * @return array{images: array<int, array{data_uri: string}>, pdfs: array<int, array{name: string, contents: string}>}
     */
    private function collectAttachments(PurchasePlan $purchasePlan): array
    {
        $attachments = ['images' => [], 'pdfs' => []];
        $seenPaths = [];

        foreach ($purchasePlan->items as $item) {
            foreach ($item->imageAttachmentPaths() as $path) {
                if (isset($seenPaths[$path])) {
                    continue;
                }

                $seenPaths[$path] = true;
                [$contents, $mimeType] = $this->readAttachment($path);

                if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
                    throw new RuntimeException('Jenis lampiran gambar tidak didukung untuk PDF: '.basename($path).'.');
                }

                $attachments['images'][] = [
                    'data_uri' => $this->pdfAttachmentAssembler->imageDataUri($contents),
                ];
            }

            $pdfPaths = $item->pdf_attachments;

            if ($pdfPaths === null) {
                continue;
            }

            if (! is_array($pdfPaths)) {
                throw new RuntimeException('Daftar lampiran PDF Order Plan memiliki format yang tidak valid.');
            }

            foreach ($pdfPaths as $path) {
                if (! is_string($path) || blank($path)) {
                    throw new RuntimeException('Path lampiran PDF Order Plan tidak valid.');
                }

                if (isset($seenPaths[$path])) {
                    continue;
                }

                $seenPaths[$path] = true;
                [$contents, $mimeType] = $this->readAttachment($path);

                if ($mimeType !== 'application/pdf') {
                    throw new RuntimeException('Jenis lampiran PDF tidak didukung: '.basename($path).'.');
                }

                $attachments['pdfs'][] = [
                    'name' => $item->item_name.' ('.basename($path).')',
                    'contents' => $contents,
                ];
            }
        }

        return $attachments;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function readAttachment(string $path): array
    {
        if (
            ! str_starts_with($path, 'purchase-plan-item-attachments/')
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            throw new RuntimeException('Path lampiran Order Plan tidak valid.');
        }

        $storage = Storage::disk('local');

        if (! $storage->exists($path)) {
            throw new RuntimeException('Lampiran Order Plan tidak ditemukan: '.basename($path).'.');
        }

        $contents = $storage->get($path);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

        if (! is_string($mimeType)) {
            throw new RuntimeException('Jenis file lampiran tidak dapat ditentukan: '.basename($path).'.');
        }

        return [$contents, $mimeType];
    }
}
