<?php

namespace App\Actions\PurchaseRequests;

use App\Enums\SignaturePosition;
use App\Models\PurchaseRequest;
use App\Services\Pdf\PdfAttachmentAssembler;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class GeneratePurchaseRequestPacket
{
    public function __construct(private PdfAttachmentAssembler $pdfAttachmentAssembler) {}

    /**
     * Generate and privately store the approved purchase request packet.
     */
    public function handle(PurchaseRequest $purchaseRequest, bool $force = false): string
    {
        if (! $purchaseRequest->isFullyApprovedByPresidentDirector()) {
            throw new RuntimeException('PDF hanya dapat dibuat setelah persetujuan Presiden Direktur selesai.');
        }

        $packetPath = 'purchase-request-packets/'.$purchaseRequest->getKey().'.pdf';

        if (
            ! $force
            &&
            $purchaseRequest->packet_pdf_path === $packetPath
            && Storage::disk('local')->exists($packetPath)
        ) {
            return $packetPath;
        }

        $purchaseRequest->loadMissing([
            'requestedBy.employee',
            'approvalHistories.actor',
            'items.commercialBidTabulation.purchasePlanItem.purchasePlan',
        ]);

        $attachments = $this->collectAttachments($purchaseRequest);
        $signatures = $this->collectSignatures($purchaseRequest);
        $logoContents = file_get_contents(public_path('images/lbilogo_rendered.png'));

        if (! is_string($logoContents)) {
            throw new RuntimeException('Logo perusahaan tidak dapat dibaca untuk PDF permintaan.');
        }

        $requestPdf = Pdf::loadView('purchase-requests.packet', [
            'purchaseRequest' => $purchaseRequest,
            'signatures' => $signatures,
            'logoDataUri' => 'data:image/png;base64,'.base64_encode($logoContents),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
            ])
            ->output();

        $pdfContents = $this->pdfAttachmentAssembler->append(
            $requestPdf,
            $attachments['images'],
            $attachments['pdfs'],
        );

        if (! Storage::disk('local')->put($packetPath, $pdfContents)) {
            throw new RuntimeException('PDF permintaan tidak dapat disimpan ke penyimpanan privat.');
        }

        $purchaseRequest->forceFill(['packet_pdf_path' => $packetPath])->save();

        return $packetPath;
    }

    /**
     * @return array{images: array<int, array{data_uri: string}>, pdfs: array<int, array{name: string, contents: string}>}
     */
    private function collectAttachments(PurchaseRequest $purchaseRequest): array
    {
        $attachments = ['images' => [], 'pdfs' => []];
        $seenPaths = [];

        foreach ($purchaseRequest->packetAttachmentEntries() as $attachment) {
            $this->appendAttachments(
                $attachments,
                $seenPaths,
                $attachment['path'],
                $attachment['title'],
            );
        }

        return $attachments;
    }

    /**
     * @param  array{images: array<int, array{data_uri: string}>, pdfs: array<int, array{name: string, contents: string}>}  $attachments
     * @param  array<string, true>  $seenPaths
     */
    private function appendAttachments(
        array &$attachments,
        array &$seenPaths,
        mixed $paths,
        string $title,
    ): void {
        if ($paths === null || $paths === '') {
            return;
        }

        foreach (is_array($paths) ? $paths : [$paths] as $path) {
            if (! is_string($path) || blank($path)) {
                throw new RuntimeException('Lampiran tersimpan memiliki format path yang tidak valid.');
            }

            if (isset($seenPaths[$path])) {
                continue;
            }

            $seenPaths[$path] = true;
            [$contents, $mimeType] = $this->readStoredFile($path);
            $name = basename($path);

            if ($mimeType === 'application/pdf') {
                $attachments['pdfs'][] = [
                    'name' => $title.' ('.$name.')',
                    'contents' => $contents,
                ];

                continue;
            }

            if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
                throw new RuntimeException('Jenis lampiran tidak didukung untuk PDF: '.$name.' ('.$mimeType.').');
            }

            $attachments['images'][] = [
                'data_uri' => $this->pdfAttachmentAssembler->imageDataUri($contents),
            ];
        }
    }

    /**
     * @return array<int, array{position: string, name: string, data_uri: string}>
     */
    private function collectSignatures(PurchaseRequest $purchaseRequest): array
    {
        $signatures = [];
        $approvalPositions = array_values(array_filter(
            $purchaseRequest->signingPositions(),
            static fn (SignaturePosition $position): bool => $position !== SignaturePosition::User,
        ));
        $approvedHistory = $purchaseRequest->approvalHistories
            ->where('round', $purchaseRequest->approval_round)
            ->where('action', 'approved')
            ->where('stage', '!=', SignaturePosition::User->value)
            ->values();

        foreach ($purchaseRequest->signingPositions() as $position) {
            $signature = $purchaseRequest->getAttribute($position->signatureField());
            $legacyStage = $purchaseRequest->approvalStep($position)['legacy_stage'] ?? null;

            if (blank($signature) && is_string($legacyStage)) {
                $signature = $purchaseRequest->getAttribute($legacyStage.'_signature');
            }

            if (blank($signature) && $position === SignaturePosition::PresidentDirectorLbi) {
                $signature = $purchaseRequest->getAttribute('bod_director_lbi_signature');
            }

            if (! is_string($signature) || blank($signature)) {
                throw new RuntimeException('Tanda tangan '.$position->getLabel().' tidak tersedia.');
            }

            $latestApproval = null;

            if ($position !== SignaturePosition::User) {
                $latestApproval = $approvedHistory
                    ->filter(fn ($approval): bool => in_array(
                        $approval->stage,
                        [$position->value, $purchaseRequest->approvalStep($position)['legacy_stage'] ?? null],
                        true,
                    ))
                    ->last();
                $approvalIndex = array_search($position, $approvalPositions, true);
                $latestApproval ??= $approvalIndex === false ? null : $approvedHistory->get($approvalIndex);
            }

            $signatures[] = [
                'position' => $position->value,
                'name' => $position === SignaturePosition::User
                    ? ($purchaseRequest->requestedBy?->employee?->name ?? $purchaseRequest->requestedBy?->name ?? $position->getLabel())
                    : ($latestApproval?->actor?->name ?? $purchaseRequest->signerNameFor($position) ?? $position->getLabel()),
                'data_uri' => $this->signatureDataUri($signature),
                'signed_at' => $position === SignaturePosition::User
                    ? $purchaseRequest->created_at
                    : $latestApproval?->acted_at,
            ];
        }

        return $signatures;
    }

    private function signatureDataUri(string $signature): string
    {
        if (preg_match('/^data:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)$/', $signature, $matches) === 1) {
            $contents = base64_decode($matches[2], true);

            if ($contents !== false) {
                $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

                if ($mimeType === 'image/png' || $mimeType === 'image/jpeg') {
                    return 'data:'.$mimeType.';base64,'.base64_encode($contents);
                }
            }

            throw new RuntimeException('Data tanda tangan tidak dapat dibaca sebagai gambar PNG atau JPEG.');
        }

        [$contents, $mimeType] = $this->readStoredFile($signature);

        if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Format tanda tangan harus berupa gambar PNG atau JPEG.');
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function readStoredFile(string $path): array
    {
        if (Str::startsWith($path, '/') || str_contains($path, '..') || str_contains($path, '\\')) {
            throw new RuntimeException('Path lampiran tidak valid.');
        }

        foreach (['public', 'local'] as $disk) {
            $storage = Storage::disk($disk);

            if (! $storage->exists($path)) {
                continue;
            }

            $contents = $storage->get($path);
            $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

            if (! is_string($mimeType)) {
                throw new RuntimeException('Jenis file lampiran tidak dapat ditentukan: '.basename($path).'.');
            }

            return [$contents, $mimeType];
        }

        throw new RuntimeException('Lampiran tidak ditemukan pada penyimpanan: '.basename($path).'.');
    }
}
