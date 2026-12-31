<?php

namespace App\Filament\Resources\CommercialBidTabulations\Schemas;

use App\Models\CommercialBidTabulation;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

class CommercialBidTabulationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company')
                    ->label('Company')
                    ->options([
                        'lbi' => 'LBI',
                        'lba' => 'LBA',
                    ])
                    ->default(function (): string {
                        $userCompany = auth()->user()?->company;

                        return in_array($userCompany, ['lbi', 'lba'], true) ? $userCompany : 'lbi';
                    })
                    ->live(),

                Placeholder::make('commercial_bid_tabulation_header')
                    ->hiddenLabel()
                    ->content(fn (Get $get, ?CommercialBidTabulation $record): View => view(
                        'filament.forms.components.commercial-bid-tabulation-header',
                        [
                            'company' => self::selectedCompany($record, $get),
                            'docNumber' => 'FRM-PRC-001-05',
                            'cbNumber' => '00/CBT/LBI/BPN/x-2026',
                            'prNumber' => '00/LBI/BPN/x-2026',
                            'tabulationDate' => today()->format('d-m-Y'),
                            'projectNumber' => '-',
                        ],
                    ))
                    ->columnSpanFull(),

                TextInput::make('title')
                    ->label('Judul Commercial Bid Tabulation')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Hidden::make('suppliers')
                    ->default(fn (?CommercialBidTabulation $record): array => $record === null
                        ? self::defaultSuppliers()
                        : self::suppliersFromRecord($record)),

                Hidden::make('items')
                    ->default(fn (?CommercialBidTabulation $record): array => $record === null
                        ? self::defaultItems()
                        : self::itemsFromRecord($record)),

                Section::make('Commercial Bid Tabulation by Supplier')
                    ->columnSpanFull()
                    ->schema([
                        ViewField::make('commercial_bid_tabulation_table')
                            ->hiddenLabel()
                            ->dehydrated(false)
                            ->view('filament.forms.components.commercial-bid-tabulation-table')
                            ->columnSpanFull(),
                    ]),

                Section::make('Lampiran Penawaran')
                    ->description('Unggah gambar (JPG/PNG) atau PDF penawaran untuk masing-masing pemasok.')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        Grid::make([
                            'default' => 1,
                        ])
                            ->schema([
                                self::supplierAttachmentUpload(0),
                                self::supplierAttachmentUpload(1),
                                self::supplierAttachmentUpload(2),
                                self::supplierAttachmentUpload(3),
                            ]),
                    ]),
            ]);
    }

    private static function supplierAttachmentUpload(int $supplierIndex): FileUpload
    {
        return FileUpload::make("supplier_attachments.{$supplierIndex}")
            ->label('Lampiran Pemasok '.($supplierIndex + 1))
            ->multiple()
            ->disk('public')
            ->directory('commercial-bid-tabulations')
            ->acceptedFileTypes([
                'image/jpeg',
                'image/png',
                'application/pdf',
            ])
            ->maxSize(10240)
            ->default(fn (?CommercialBidTabulation $record): array => self::supplierAttachmentsFromRecord($record, $supplierIndex))
            ->visible(function (Get $get) use ($supplierIndex): bool {
                $suppliers = $get('suppliers');

                return is_array($suppliers) && array_key_exists($supplierIndex, $suppliers);
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultSuppliers(): array
    {
        return [
            [
                'supplier_name' => '',
                'quote_number' => '',
                'quote_date' => '',
                'valid_until' => '',
                'is_pkp' => 0,
                'is_selected' => false,
            ],
            [
                'supplier_name' => '',
                'quote_number' => '',
                'quote_date' => '',
                'valid_until' => '',
                'is_pkp' => 1,
                'is_selected' => false,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultItems(): array
    {
        return [[
            'product_name' => '',
            'qty' => 1,
            'unit' => 'Pcs',
            'specification' => '',
            'quotes' => [
                0 => [
                    'unit_price' => 0,
                    'shipping_cost' => 0,
                    'tax_amount' => 0,
                    'total_price' => 0,
                    'notes' => '',
                ],
                1 => [
                    'unit_price' => 0,
                    'shipping_cost' => 0,
                    'tax_amount' => 0,
                    'total_price' => 0,
                    'notes' => '',
                ],
            ],
        ]];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function suppliersFromRecord(CommercialBidTabulation $record): array
    {
        $products = array_values(array_filter($record->products ?? [], 'is_array'));

        if ($products === []) {
            return self::defaultSuppliers();
        }

        return array_map(static fn (array $product): array => [
            'supplier_name' => (string) ($product['supplier_name'] ?? ''),
            'quote_number' => (string) ($product['quote_number'] ?? ''),
            'quote_date' => (string) ($product['quote_date'] ?? ''),
            'valid_until' => (string) ($product['valid_until'] ?? ''),
            'is_pkp' => (int) ($product['is_pkp'] ?? 0),
            'is_selected' => (bool) ($product['is_selected'] ?? false),
        ], array_slice($products, 0, 4));
    }

    /**
     * @return array<int, string>
     */
    private static function supplierAttachmentsFromRecord(?CommercialBidTabulation $record, int $supplierIndex): array
    {
        $product = $record?->products[$supplierIndex] ?? [];

        if (! is_array($product)) {
            return [];
        }

        $attachments = $product['attachment'] ?? [];
        $attachments = is_array($attachments) ? $attachments : [$attachments];

        return array_values(array_filter(
            $attachments,
            static fn (mixed $attachment): bool => is_string($attachment) && filled($attachment),
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function itemsFromRecord(CommercialBidTabulation $record): array
    {
        $products = array_values(array_filter($record->products ?? [], 'is_array'));

        if ($products === []) {
            return self::defaultItems();
        }

        $supplierCount = max(2, count($products));
        $firstProduct = $products[0];
        $specifications = array_values(array_filter($firstProduct['specifications'] ?? [], 'is_array'));

        if ($specifications === []) {
            return self::defaultItems();
        }

        return array_map(static function (array $specification, int $itemIndex) use ($products, $supplierCount): array {
            $quotes = [];

            foreach (range(0, $supplierCount - 1) as $supplierIndex) {
                $product = $products[$supplierIndex] ?? [];
                $productSpecifications = array_values(array_filter($product['specifications'] ?? [], 'is_array'));
                $itemSpecification = $productSpecifications[$itemIndex] ?? [];

                $quotes[$supplierIndex] = [
                    'unit_price' => (float) ($itemSpecification['unit_price'] ?? 0),
                    'shipping_cost' => (float) ($itemSpecification['shipping_cost'] ?? 0),
                    'tax_amount' => (float) ($itemSpecification['tax_amount'] ?? 0),
                    'total_price' => (float) ($itemSpecification['total_price'] ?? 0),
                    'notes' => (string) ($itemSpecification['notes'] ?? ''),
                ];
            }

            return [
                'product_name' => (string) ($specification['name'] ?? ''),
                'qty' => (float) ($specification['qty'] ?? 1),
                'unit' => (string) ($specification['unit'] ?? 'Pcs'),
                'specification' => (string) ($specification['value'] ?? ''),
                'quotes' => $quotes,
            ];
        }, $specifications, array_keys($specifications));
    }

    /**
     * @param  array<int, array<string, mixed>>  $suppliers
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function buildProducts(array $suppliers, array $items): array
    {
        return array_map(static function (array $supplier, int $supplierIndex) use ($items): array {
            $specifications = [];
            $subtotal = 0.0;
            $shippingCost = 0.0;
            $taxAmount = 0.0;

            foreach ($items as $item) {
                $quote = $item['quotes'][$supplierIndex] ?? [];
                $unitPrice = (float) ($quote['unit_price'] ?? 0);
                $quantity = max(1, (float) ($item['qty'] ?? 1));
                $itemShippingCost = (float) ($quote['shipping_cost'] ?? 0);
                $itemTaxAmount = (float) ($quote['tax_amount'] ?? 0);
                $itemTotal = ($quantity * $unitPrice) + $itemShippingCost + $itemTaxAmount;

                $subtotal += $quantity * $unitPrice;
                $shippingCost += $itemShippingCost;
                $taxAmount += $itemTaxAmount;

                $specifications[] = [
                    'name' => (string) ($item['product_name'] ?? ''),
                    'value' => (string) ($item['specification'] ?? ''),
                    'qty' => $quantity,
                    'unit' => (string) ($item['unit'] ?? 'Pcs'),
                    'unit_price' => $unitPrice,
                    'shipping_cost' => $itemShippingCost,
                    'tax_amount' => $itemTaxAmount,
                    'total_price' => $itemTotal,
                    'notes' => (string) ($quote['notes'] ?? ''),
                ];
            }

            $firstItem = $items[0] ?? [];
            $firstQuote = $firstItem['quotes'][$supplierIndex] ?? [];

            return [
                ...$supplier,
                'product_name' => (string) ($firstItem['product_name'] ?? ''),
                'unit_price' => (float) ($firstQuote['unit_price'] ?? 0),
                'shipping_cost' => $shippingCost,
                'tax_amount' => $taxAmount,
                'total_price' => $subtotal + $shippingCost + $taxAmount,
                'specifications' => $specifications,
            ];
        }, array_slice($suppliers, 0, 4), array_keys(array_slice($suppliers, 0, 4)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     * @param  array<int, mixed>  $supplierAttachments
     * @return array<int, array<string, mixed>>
     */
    public static function applySupplierAttachments(array $products, array $supplierAttachments): array
    {
        $products = array_values(array_filter($products, 'is_array'));

        foreach ($supplierAttachments as $supplierIndex => $attachments) {
            if (! is_int($supplierIndex) || ! array_key_exists($supplierIndex, $products)) {
                continue;
            }

            $attachments = is_array($attachments) ? $attachments : [$attachments];
            $products[$supplierIndex]['attachment'] = array_values(array_filter(
                $attachments,
                static fn (mixed $attachment): bool => is_string($attachment) && filled($attachment),
            ));
        }

        return $products;
    }

    private static function selectedCompany(?CommercialBidTabulation $record, Get $get): string
    {
        if (in_array($record?->company, ['lbi', 'lba'], true)) {
            return $record->company;
        }

        $selectedCompany = $get('company');

        if (in_array($selectedCompany, ['lbi', 'lba'], true)) {
            return $selectedCompany;
        }

        $userCompany = auth()->user()?->company;

        return in_array($userCompany, ['lbi', 'lba'], true) ? $userCompany : 'lbi';
    }
}
