<?php

namespace Tests\Unit;

use App\Filament\Resources\CommercialBidTabulations\Schemas\CommercialBidTabulationForm;
use PHPUnit\Framework\TestCase;

class CommercialBidTabulationFormTest extends TestCase
{
    public function test_supplier_attachments_are_applied_to_the_matching_products(): void
    {
        $products = [
            ['supplier_name' => 'Supplier A', 'attachment' => ['old-a.pdf']],
            ['supplier_name' => 'Supplier B', 'attachment' => ['old-b.pdf']],
        ];

        $products = CommercialBidTabulationForm::applySupplierAttachments($products, [
            0 => ['product-comparisons/new-a.pdf'],
            1 => [],
        ]);

        $this->assertSame([
            ['product-comparisons/new-a.pdf'],
            [],
        ], array_column($products, 'attachment'));
    }

    public function test_missing_supplier_upload_state_preserves_existing_attachments(): void
    {
        $products = [
            ['supplier_name' => 'Supplier A', 'attachment' => ['existing-a.pdf']],
            ['supplier_name' => 'Supplier B', 'attachment' => ['existing-b.pdf']],
        ];

        $productsWithAttachments = CommercialBidTabulationForm::applySupplierAttachments($products, []);

        $this->assertSame($products, $productsWithAttachments);
    }

    public function test_build_products_keeps_every_supplier_in_the_tabulation(): void
    {
        $suppliers = [
            ['supplier_name' => 'Supplier A', 'is_selected' => false],
            ['supplier_name' => 'Supplier B', 'is_selected' => true],
            ['supplier_name' => 'Supplier C', 'is_selected' => false],
            ['supplier_name' => 'Supplier D', 'is_selected' => false],
        ];
        $items = [
            [
                'product_name' => 'Product',
                'specification' => 'Specification',
                'qty' => 2,
                'unit' => 'Pcs',
                'quotes' => [
                    0 => ['unit_price' => 1000, 'shipping_cost' => 100, 'tax_amount' => 10],
                    1 => ['unit_price' => 2000, 'shipping_cost' => 200, 'tax_amount' => 20],
                    2 => ['unit_price' => 3000, 'shipping_cost' => 300, 'tax_amount' => 30],
                    3 => ['unit_price' => 4000, 'shipping_cost' => 400, 'tax_amount' => 40],
                ],
            ],
        ];

        $products = CommercialBidTabulationForm::buildProducts($suppliers, $items);

        $this->assertCount(4, $products);
        $this->assertSame(['Supplier A', 'Supplier B', 'Supplier C', 'Supplier D'], array_column($products, 'supplier_name'));
        $this->assertSame([false, true, false, false], array_map(
            fn (array $product): bool => $product['is_selected'] ?? false,
            $products,
        ));
    }
}
