<?php

namespace App\Filament\Resources\ProductComparisons\Schemas;

use App\Models\PurchasePlanItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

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
                    ]),
                // ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                // ->visible(fn (): bool => (bool) auth()->user()?->isStaff())
                // ->required()
                // ->live()
                // ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                //     $purchasePlanItemId = $get('purchase_plan_item_id');

                //     if (! filled($purchasePlanItemId)) {
                //         return;
                //     }

                //     $company = self::effectiveCompany($state);
                //     $sourceIsAvailable = PurchasePlanItem::query()
                //         ->whereKey($purchasePlanItemId)
                //         ->whereHas('purchasePlan', fn (Builder $query) => $query->where('company', $company))
                //         ->exists();

                //     if (! $sourceIsAvailable) {
                //         $set('purchase_plan_item_id', null);
                //     }
                // }),
                // Select::make('purchase_plan_item_id')
                //     ->label('Purchase Plan Item')
                //     ->options(fn (Get $get): array => self::purchasePlanItemOptions($get('company')))
                //     ->searchable()
                //     ->required()
                //     ->live(),
                TextInput::make('title')
                    ->label('Judul Perbandingan Produk')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
                
                Repeater::make('products')
                    ->label('Penawaran Produk dari Supplier')
                    ->addActionLabel('Tambah Supplier')
                    ->minItems(2)
                    ->defaultItems(2)
                    ->reorderable(false)
                    ->grid(fn (Get $get): array => [
                        'default' => count($get('products') ?? []) === 3 ? 3 : 2,
                    ])
                    ->schema([
                        TextInput::make('product_name')
                            ->label('Nama Produk')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('supplier_name')
                            ->label('Supplier')
                            ->required()
                            ->maxLength(255),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('unit_price')
                                    ->label('Quoted Unit Price')
                                    ->required(fn (Get $get): bool => (bool) $get('is_selected'))
                                    ->numeric(0, ',', '.')
                                    ->minValue(0)
                                    ->prefix('Rp'),
                                TextInput::make('quote_number')
                                    ->label('Quotation Number')
                                    ->maxLength(255),
                                DatePicker::make('quote_date')
                                    ->label('Quotation Date'),
                                DatePicker::make('valid_until')
                                    ->label('Valid Until'),
                                TextInput::make('shipping_cost')
                                    ->label('Shipping Cost')
                                    ->numeric(0, ',', '.')
                                    ->minValue(0)
                                    ->prefix('Rp'),
                                TextInput::make('tax_amount')
                                    ->label('Tax')
                                    ->numeric(0, ',', '.')
                                    ->minValue(0)
                                    ->prefix('Rp'),
                            ])
                            ->columnSpanFull(),
                        Toggle::make('is_selected')
                            ->label('Select This Offer')
                            ->live()
                            ->afterStateUpdated(function (bool $state, Get $get, Set $set, Toggle $component): void {
                                self::synchronizeSelectedOffer($get, $set, $component, $state);
                            })
                            ->columnSpanFull(),
                        Repeater::make('specifications')
                            ->label('Technical Specifications')
                            ->addActionLabel('Add Specification')
                            ->minItems(1)
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->columns(2)
                            ->schema([
                                Textarea::make('name')
                                    ->label('Specification')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: false)
                                    ->afterStateUpdated(function (Get $get, Set $set, Textarea $component): void {
                                        self::synchronizeSpecificationName($get, $set, $component);
                                    }),
                                Textarea::make('value')
                                    ->label('Details')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->columnSpanFull(),
                        FileUpload::make('attachment')
                            ->label('Product Images and Documents')
                            ->multiple()
                            ->disk('public')
                            ->directory('product-comparisons')
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'application/pdf',
                            ])
                            ->maxSize(10240),
                    ])
                    ->columnSpanFull(),
                Textarea::make('selection_rationale')
                    ->label('Alasan untuk Penawaran yang Dipilih')
                    ->rows(3)
                    ->required(fn (Get $get): bool => self::hasSelectedOffer($get('products')))
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function purchasePlanItemOptions(mixed $selectedCompany): array
    {
        $company = self::effectiveCompany($selectedCompany);

        if (! in_array($company, ['lbi', 'lba'], true)) {
            return [];
        }

        return PurchasePlanItem::query()
            ->with('purchasePlan')
            ->whereHas('purchasePlan', fn (Builder $query) => $query->where('company', $company))
            ->latest('id')
            ->get()
            ->mapWithKeys(fn (PurchasePlanItem $item): array => [
                $item->getKey() => implode(' — ', array_filter([
                    $item->purchasePlan?->purchase_item_name,
                    $item->item_name,
                    $item->purchasePlan?->year,
                ])),
            ])
            ->all();
    }

    private static function effectiveCompany(mixed $selectedCompany): ?string
    {
        if (auth()->user()?->isStaff()) {
            return is_string($selectedCompany) ? $selectedCompany : null;
        }

        return auth()->user()?->company;
    }

    private static function hasSelectedOffer(mixed $products): bool
    {
        return is_array($products) && collect($products)->contains(
            fn (mixed $offer): bool => is_array($offer) && (bool) ($offer['is_selected'] ?? false),
        );
    }

    private static function synchronizeSelectedOffer(Get $get, Set $set, Toggle $component, bool $isSelected): void
    {
        if (! $isSelected) {
            return;
        }

        $statePath = $component->getStatePath();

        if (blank($statePath)) {
            return;
        }

        $statePathSegments = explode('.', $statePath);
        $productsSegmentIndex = array_search('products', $statePathSegments, true);

        if ($productsSegmentIndex === false || ! isset($statePathSegments[$productsSegmentIndex + 1])) {
            return;
        }

        $productsPath = implode('.', array_slice($statePathSegments, 0, $productsSegmentIndex + 1));
        $products = $get($productsPath, true);

        if (! is_array($products)) {
            return;
        }

        $selectedProductKey = $statePathSegments[$productsSegmentIndex + 1];

        foreach ($products as $productKey => &$product) {
            if (is_array($product)) {
                $product['is_selected'] = (string) $productKey === $selectedProductKey;
            }
        }

        unset($product);

        $set($productsPath, $products, true);
    }

    private static function synchronizeSpecificationName(Get $get, Set $set, Textarea $component): void
    {
        $statePath = $component->getStatePath();

        if (blank($statePath)) {
            return;
        }

        $statePathSegments = explode('.', $statePath);
        $productsSegmentIndex = array_search('products', $statePathSegments, true);
        $specificationsSegmentIndex = array_search('specifications', $statePathSegments, true);

        if (
            $productsSegmentIndex === false
            || $specificationsSegmentIndex === false
            || ! isset($statePathSegments[$productsSegmentIndex + 1], $statePathSegments[$specificationsSegmentIndex + 1])
        ) {
            return;
        }

        $productsPath = implode('.', array_slice($statePathSegments, 0, $productsSegmentIndex + 1));
        $products = $get($productsPath, true);

        if (! is_array($products)) {
            return;
        }

        $productKey = $statePathSegments[$productsSegmentIndex + 1];
        $specificationKey = $statePathSegments[$specificationsSegmentIndex + 1];
        $specifications = $products[$productKey]['specifications'] ?? null;

        if (! is_array($specifications)) {
            return;
        }

        $specificationIndex = array_search($specificationKey, array_map('strval', array_keys($specifications)), true);

        if ($specificationIndex === false) {
            return;
        }

        $name = $component->getState();

        foreach ($products as $currentProductKey => &$product) {
            if ($currentProductKey === $productKey || ! is_array($product)) {
                continue;
            }

            $productSpecifications = $product['specifications'] ?? [];

            if (! is_array($productSpecifications)) {
                continue;
            }

            $targetSpecificationKey = array_keys($productSpecifications)[$specificationIndex] ?? null;

            if ($targetSpecificationKey === null) {
                if (blank($name)) {
                    continue;
                }

                $targetSpecificationKey = (string) Str::uuid();
                $productSpecifications[$targetSpecificationKey] = [
                    'name' => $name,
                    'value' => '',
                ];
            } else {
                $productSpecifications[$targetSpecificationKey]['name'] = $name;
            }

            $product['specifications'] = $productSpecifications;
        }

        unset($product);

        $set($productsPath, $products, true);
    }
}
