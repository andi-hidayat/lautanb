<?php

namespace Tests\Feature;

use App\Models\CommercialBidTabulation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommercialBidTabulationDocumentTest extends TestCase
{
    public function test_purchase_plan_details_are_not_shown_in_the_tabulation_document(): void
    {
        $html = view('filament.infolists.entries.commercial-bid-tabulation-document', [
            'record' => CommercialBidTabulation::make(),
        ])->render();

        $this->assertStringNotContainsString('Purchase Plan</th>', $html);
        $this->assertStringNotContainsString('Item Purchase Plan', $html);
        $this->assertStringNotContainsString('Jumlah / Satuan', $html);
    }

    public function test_create_form_stacks_supplier_price_inputs_vertically(): void
    {
        $container = new class
        {
            public function getStatePath(): ?string
            {
                return null;
            }
        };

        $html = view('filament.forms.components.commercial-bid-tabulation-table', [
            'getContainer' => fn () => $container,
        ])->render();

        $this->assertStringContainsString("label: 'Rincian Harga'", $html);
        $this->assertStringContainsString('class="cbt-price-details"', $html);
        $this->assertStringContainsString('Harga Unit (Rp)', $html);
        $this->assertStringContainsString('Ongkir (Rp)', $html);
        $this->assertStringContainsString('Pajak (Rp)', $html);
    }

    public function test_pdf_attachments_can_be_expanded_in_the_tabulation_document(): void
    {
        $storageRoot = sys_get_temp_dir().'/commercial-bid-tabulation-preview-'.getmypid();
        $originalPublicDisk = Storage::disk('public');

        try {
            Storage::set('public', Storage::build([
                'driver' => 'local',
                'root' => $storageRoot,
                'url' => '/storage',
                'throw' => true,
            ]));

            $attachmentPath = 'product-comparisons/specification.pdf';
            Storage::disk('public')->put($attachmentPath, 'PDF document');

            $commercialBidTabulation = CommercialBidTabulation::make([
                'products' => [
                    [
                        'product_name' => 'Product A',
                        'supplier_name' => 'Supplier A',
                        'quote_number' => 'Q-1',
                        'quote_date' => '2026-12-30',
                        'valid_until' => '2027-01-30',
                        'is_pkp' => 0,
                        'specifications' => [
                            [
                                'name' => 'Grade',
                                'value' => 'A',
                                'qty' => 1,
                                'unit' => 'Pcs',
                                'unit_price' => 5000,
                                'shipping_cost' => 500,
                                'tax_amount' => 300,
                            ],
                        ],
                        'attachment' => [$attachmentPath],
                    ],
                ],
            ]);

            $html = view('filament.infolists.entries.commercial-bid-tabulation-document', [
                'record' => $commercialBidTabulation,
            ])->render();

            $this->assertStringContainsString('<dl class="cbt-view-meta">', $html);
            $this->assertStringContainsString('<dt>No. Penawaran:</dt>', $html);
            $this->assertStringContainsString('<dd>Q-1</dd>', $html);
            $this->assertStringContainsString('<dt>PPN 11%:</dt>', $html);
            $this->assertStringContainsString('<dd>Tidak</dd>', $html);
            $this->assertStringContainsString('<dt>Tgl. Penawaran:</dt>', $html);
            $this->assertStringContainsString('<dd>2026-12-30</dd>', $html);
            $this->assertStringContainsString('<dt>Berlaku Sampai:</dt>', $html);
            $this->assertStringContainsString('<dd>2027-01-30</dd>', $html);
            $this->assertStringContainsString('class="cbt-view-price-details"', $html);
            $this->assertStringContainsString('Rincian Harga', $html);
            $this->assertStringContainsString('Harga Unit (Rp)', $html);
            $this->assertStringContainsString('Ongkir (Rp)', $html);
            $this->assertStringContainsString('Pajak (Rp)', $html);
            $this->assertStringContainsString('Total Harga', $html);
            $this->assertStringContainsString('Lihat PDF:', $html);
            $this->assertStringContainsString('x-data="{ isOpen: false }"', $html);
            $this->assertStringContainsString('@click="isOpen = !isOpen"', $html);
            $this->assertStringContainsString('<template x-if="isOpen">', $html);
            $this->assertStringContainsString('<purchase-request-pdf-preview', $html);
            $this->assertStringContainsString(
                'data-pdf-url="/storage/product-comparisons/specification.pdf"',
                $html,
            );
            $this->assertStringContainsString('data-pdf-container', $html);
        } finally {
            Storage::set('public', $originalPublicDisk);
            File::deleteDirectory($storageRoot);
        }
    }
}
