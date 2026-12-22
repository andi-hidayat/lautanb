<?php

namespace App\Filament\Resources\ProductComparisons\Schemas;

use App\Models\ProductComparison;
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

class ProductComparisonForm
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

                Placeholder::make('comparison_header')
                    ->hiddenLabel()
                    ->content(fn (Get $get, ?ProductComparison $record): View => view(
                        'filament.forms.components.product-comparison-header',
                        [
                            'company' => self::selectedCompany($record, $get),
                            'docNumber' => 'FRM-PRC-001-05',
                            'cbNumber' => '00/CBT/LBI/BPN/x-2026',
                            'prNumber' => '00/LBI/BPN/x-2026',
                            'comparisonDate' => today()->format('d-m-Y'),
                            'projectNumber' => '-',
                        ],
                    ))
                    ->columnSpanFull(),

                TextInput::make('title')
                    ->label('Judul Perbandingan Produk')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Hidden::make('suppliers')
                    ->default(fn (): array => self::defaultSuppliers()),

                Hidden::make('items')
                    ->default(fn (): array => self::defaultItems()),

                Section::make('Tabulasi Perbandingan Pemasok')
                    ->columnSpanFull()
                    ->schema([
                        ViewField::make('comparison_table')
                            ->hiddenLabel()
                            ->dehydrated(false)
                            ->view('filament.forms.components.product-comparison-table')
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
                            'md' => 2,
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
            ->directory('product-comparisons')
            ->acceptedFileTypes([
                'image/jpeg',
                'image/png',
                'application/pdf',
            ])
            ->maxSize(10240);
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
        return array_map(static fn (): array => [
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
        ], range(1, 3));
    }

    private static function selectedCompany(?ProductComparison $record, Get $get): string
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
