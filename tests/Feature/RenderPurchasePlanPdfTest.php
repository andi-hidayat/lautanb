<?php

namespace Tests\Feature;

use App\Actions\PurchasePlans\RenderPurchasePlanPdf;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Services\Pdf\PdfAttachmentAssembler;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Barryvdh\DomPDF\PDF;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RenderPurchasePlanPdfTest extends TestCase
{
    use RefreshDatabase;

    private ?string $storagePath = null;

    public function test_lba_purchase_plan_pdf_renders_the_amanah_company_name(): void
    {
        $purchasePlan = PurchasePlan::factory()->create([
            'company' => 'lba',
        ]);

        $html = view('purchase-plans.purchase-order-pdf', [
            'plan' => $purchasePlan,
            'logoDataUri' => 'data:image/png;base64,ZmFrZQ==',
        ])->render();

        $this->assertStringContainsString('PT LAUTAN BERKAH AMANAH', $html);
        $this->assertStringNotContainsString('PT LAUTAN BERKAH INTERNASIONAL', $html);
    }

    public function test_it_appends_image_and_pdf_item_attachments_to_the_purchase_plan_pdf(): void
    {
        $this->storagePath = sys_get_temp_dir().'/purchase-plan-pdf-test-'.bin2hex(random_bytes(8));
        config(['filesystems.disks.local.root' => $this->storagePath]);
        Storage::forgetDisk('local');

        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);
        $pdfContents = "%PDF-1.4\n% PDF attachment fixture";
        $imagePath = 'purchase-plan-item-attachments/1/evidence.png';
        $pdfPath = 'purchase-plan-item-attachments/1/quotation.pdf';
        Storage::disk('local')->put($imagePath, $imageContents);
        Storage::disk('local')->put($pdfPath, $pdfContents);

        $purchasePlan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'item_name' => 'Kamera CCTV',
                'attachment' => $imagePath,
                'image_attachments' => [$imagePath],
                'pdf_attachments' => [$pdfPath],
            ]), 'items')
            ->create();
        $pdf = Mockery::mock(PDF::class);
        $pdf->shouldReceive('loadView')
            ->once()
            ->withArgs(fn (string $viewName, array $data): bool => (
                $viewName === 'purchase-plans.purchase-order-pdf'
                && $data['plan']->is($purchasePlan)
                && str_starts_with($data['logoDataUri'], 'data:image/png;base64,')
            ))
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
            ->andReturn('%PDF-purchase-plan');
        $this->app->instance('dompdf.wrapper', $pdf);

        $assembler = $this->mock(PdfAttachmentAssembler::class);
        $assembler->shouldReceive('imageDataUri')
            ->once()
            ->with($imageContents)
            ->andReturn('data:image/jpeg;base64,aW1hZ2U=');
        $assembler->shouldReceive('append')
            ->once()
            ->withArgs(function (string $basePdf, array $images, array $pdfs) use ($pdfContents): bool {
                return $basePdf === '%PDF-purchase-plan'
                    && $images === [['data_uri' => 'data:image/jpeg;base64,aW1hZ2U=']]
                    && count($pdfs) === 1
                    && $pdfs[0]['contents'] === $pdfContents;
            })
            ->andReturn('%PDF-purchase-plan-with-attachments');

        $renderedPdf = app(RenderPurchasePlanPdf::class)->handle($purchasePlan);

        $this->assertSame('%PDF-purchase-plan-with-attachments', $renderedPdf);
    }

    public function test_it_rejects_attachment_paths_outside_the_private_order_plan_directory(): void
    {
        $purchasePlan = PurchasePlan::factory()
            ->has(PurchasePlanItem::factory()->state([
                'attachment' => '../private/evidence.png',
            ]), 'items')
            ->create();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Path lampiran Order Plan tidak valid.');

        app(RenderPurchasePlanPdf::class)->handle($purchasePlan);
    }

    public function test_pdf_attachments_are_included_after_the_order_plan_document(): void
    {
        $purchasePlanPdf = PdfFacade::loadHTML('<h1>Order Plan cover marker</h1>')->output();
        $attachmentPdf = PdfFacade::loadHTML('<h1>Quotation attachment marker</h1>')->output();

        $mergedPdf = app(PdfAttachmentAssembler::class)->append(
            $purchasePlanPdf,
            [],
            [['name' => 'quotation.pdf', 'contents' => $attachmentPdf]],
        );
        $textExtraction = new Process([
            'gs',
            '-q',
            '-dNOPAUSE',
            '-dBATCH',
            '-sDEVICE=txtwrite',
            '-sOutputFile=-',
            '-',
        ]);
        $textExtraction->setInput($mergedPdf);
        $textExtraction->mustRun();
        $mergedText = preg_replace('/\s+/', ' ', $textExtraction->getOutput());

        $this->assertIsString($mergedText);
        $this->assertStringContainsString('Order Plan cover marker', $mergedText);
        $this->assertStringContainsString('Quotation attachment marker', $mergedText);
    }

    public function test_image_attachments_are_encoded_for_pdf_rendering(): void
    {
        $imageContents = file_get_contents(public_path('images/lbilogo_rendered.png'));
        $this->assertIsString($imageContents);

        $dataUri = app(PdfAttachmentAssembler::class)->imageDataUri($imageContents);
        $matches = preg_match('/^data:image\/(?:jpeg|png);base64,([A-Za-z0-9+\/=]+)$/', $dataUri, $parts);
        $decodedImage = $matches === 1 ? base64_decode($parts[1], true) : false;

        $this->assertIsString($decodedImage);
        $this->assertContains((new \finfo(FILEINFO_MIME_TYPE))->buffer($decodedImage), ['image/jpeg', 'image/png']);
    }

    protected function tearDown(): void
    {
        if ($this->storagePath !== null) {
            File::deleteDirectory($this->storagePath);
        }

        parent::tearDown();
    }
}
