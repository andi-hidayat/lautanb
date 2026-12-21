<?php

namespace App\Filament\Resources\OfficeSupplies\Schemas;

use App\Models\OfficeSupply;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficeSupplyForm
{
    public static function supplySelect(): Select
    {
        return Select::make('office_supply_id')
            ->label('Nama Barang')
            ->options(fn (): array => OfficeSupply::query()->orderBy('name')->pluck('name', 'id')->all())
            ->searchable()
            ->preload()
            ->required()
            ->createOptionForm([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
            ])
            ->createOptionUsing(static function (array $data): int {
                return (int) OfficeSupply::query()->create([
                    'name' => $data['name'],
                    'unit' => 'pcs',
                    'storage_location' => '-',
                    'opening_stock' => 0,
                    'purchased_quantity' => 0,
                ])->getKey();
            })
            ->disableOptionsWhenSelectedInSiblingRepeaterItems();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Repeater::make('items')
                    ->label('Daftar Barang ATK')
                    ->table([
                        TableColumn::make('Nama Barang')->width('25%'), // Lebih besar
                        TableColumn::make('Lokasi')->width('25%'),      // Lebih besar
                        TableColumn::make('Stok Awal')->width('12%'),   // Lebih kecil
                        TableColumn::make('Tambah')->width('12%'),      // Lebih kecil
                        TableColumn::make('Satuan')->width('10%'),      // Lebih kecil
                        TableColumn::make('Catatan')->width('16%'),
                    ])
                    ->schema([
                        self::supplySelect(),
                        TextInput::make('storage_location')->required(),
                        TextInput::make('opening_stock')->numeric()->default(0)->required(),
                        TextInput::make('purchased_quantity')->numeric()->default(0)->required(),
                        TextInput::make('unit')->required(),
                        Textarea::make('notes')
                            ->rows(1)
                            ->extraInputAttributes([
                                'class' => 'resize-y',
                                'style' => 'min-height: 2.25rem;',
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
