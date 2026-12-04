<?php

namespace App\Services\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Imagick;
use ImagickPixel;
use RuntimeException;
use Symfony\Component\Process\Process;

class PdfAttachmentAssembler
{
    private const F4_WIDTH_POINTS = '595.28';

    private const F4_HEIGHT_POINTS = '935.43';

    /**
     * @param  array<int, array{data_uri: string}>  $images
     * @param  array<int, array{name: string, contents: string}>  $pdfs
     */
    public function append(string $basePdf, array $images, array $pdfs): string
    {
        $pdfParts = [$basePdf];

        foreach (array_chunk($images, 4) as $attachmentPage) {
            $pdfParts[] = Pdf::loadView('purchase-requests.attachments', [
                'attachmentPage' => $attachmentPage,
            ])
                ->setPaper([
                    0,
                    0,
                    (float) self::F4_WIDTH_POINTS,
                    (float) self::F4_HEIGHT_POINTS,
                ], 'portrait')
                ->setOption([
                    'isRemoteEnabled' => false,
                    'isPhpEnabled' => false,
                ])
                ->output();
        }

        foreach ($pdfs as $attachment) {
            $pdfParts[] = $this->normalizePdf($attachment['contents']);
        }

        return $this->mergePdfParts($pdfParts);
    }

    public function imageDataUri(string $contents): string
    {
        $imageMetadata = getimagesizefromstring($contents);

        if (
            ! is_array($imageMetadata)
            || ! in_array($imageMetadata['mime'] ?? null, ['image/jpeg', 'image/png'], true)
        ) {
            throw new RuntimeException('Lampiran gambar harus berupa file PNG atau JPEG yang valid.');
        }

        $pixelCount = $imageMetadata[0] * $imageMetadata[1];

        if ($pixelCount > 40_000_000) {
            throw new RuntimeException('Ukuran piksel lampiran gambar terlalu besar untuk diproses.');
        }

        if (! class_exists(Imagick::class)) {
            return 'data:'.$imageMetadata['mime'].';base64,'.base64_encode($contents);
        }

        $image = new Imagick;
        $image->readImageBlob($contents);
        $image->setIteratorIndex(0);
        $image->autoOrient();
        $image->setImageBackgroundColor(new ImagickPixel('#ffffff'));
        $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
        $image->thumbnailImage(600, 930, true, true);
        $image->stripImage();
        $image->setImageFormat('jpeg');
        $image->setImageCompression(Imagick::COMPRESSION_JPEG);
        $image->setImageCompressionQuality(78);

        return 'data:image/jpeg;base64,'.base64_encode($image->getImageBlob());
    }

    private function normalizePdf(string $contents): string
    {
        $temporaryPaths = [];

        try {
            $inputPath = $this->writeTemporaryPdf($contents, $temporaryPaths);
            $outputPath = tempnam(sys_get_temp_dir(), 'pdf-attachment-f4-');

            if ($outputPath === false) {
                throw new RuntimeException('File sementara untuk menormalkan PDF tidak dapat dibuat.');
            }

            $temporaryPaths[] = $outputPath;
            $process = new Process([
                'gs',
                '-q',
                '-dSAFER',
                '-dNOPAUSE',
                '-dBATCH',
                '-sDEVICE=pdfwrite',
                '-dCompatibilityLevel=1.4',
                '-dPDFSETTINGS=/ebook',
                '-dAutoRotatePages=/None',
                '-dFIXEDMEDIA',
                '-dPDFFitPage',
                '-dDEVICEWIDTHPOINTS='.self::F4_WIDTH_POINTS,
                '-dDEVICEHEIGHTPOINTS='.self::F4_HEIGHT_POINTS,
                '-sOutputFile='.$outputPath,
                $inputPath,
            ]);
            $process->setTimeout(120);
            $process->mustRun();

            $normalizedContents = file_get_contents($outputPath);

            if (! is_string($normalizedContents) || $normalizedContents === '') {
                throw new RuntimeException('PDF lampiran hasil normalisasi kosong atau tidak dapat dibaca.');
            }

            return $normalizedContents;
        } finally {
            $this->removeTemporaryFiles($temporaryPaths);
        }
    }

    /**
     * @param  array<int, string>  $pdfParts
     */
    private function mergePdfParts(array $pdfParts): string
    {
        if (count($pdfParts) === 1) {
            return $pdfParts[0];
        }

        $temporaryPaths = [];

        try {
            $inputPaths = [];

            foreach ($pdfParts as $pdfPart) {
                $inputPaths[] = $this->writeTemporaryPdf($pdfPart, $temporaryPaths);
            }

            $mergedPath = tempnam(sys_get_temp_dir(), 'pdf-attachments-');

            if ($mergedPath === false) {
                throw new RuntimeException('File sementara untuk menggabungkan lampiran tidak dapat dibuat.');
            }

            $temporaryPaths[] = $mergedPath;
            $process = new Process([
                'gs',
                '-q',
                '-dSAFER',
                '-dNOPAUSE',
                '-dBATCH',
                '-sDEVICE=pdfwrite',
                '-dAutoRotatePages=/None',
                '-sOutputFile='.$mergedPath,
                ...$inputPaths,
            ]);
            $process->setTimeout(120);
            $process->mustRun();

            $mergedContents = file_get_contents($mergedPath);

            if (! is_string($mergedContents) || $mergedContents === '') {
                throw new RuntimeException('PDF gabungan kosong atau tidak dapat dibaca.');
            }

            return $mergedContents;
        } finally {
            $this->removeTemporaryFiles($temporaryPaths);
        }
    }

    /**
     * @param  array<int, string>  $temporaryPaths
     */
    private function writeTemporaryPdf(string $contents, array &$temporaryPaths): string
    {
        $path = tempnam(sys_get_temp_dir(), 'pdf-attachment-source-');

        if ($path === false) {
            throw new RuntimeException('File sementara untuk PDF tidak dapat dibuat.');
        }

        $temporaryPaths[] = $path;

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('PDF tidak dapat ditulis ke file sementara.');
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $temporaryPaths
     */
    private function removeTemporaryFiles(array $temporaryPaths): void
    {
        foreach ($temporaryPaths as $temporaryPath) {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }
}
