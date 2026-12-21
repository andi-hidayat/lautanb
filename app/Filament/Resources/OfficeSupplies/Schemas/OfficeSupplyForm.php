<?php

namespace App\Filament\Resources\OfficeSupplies\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Schema;

class OfficeSupplyForm
{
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
        TextInput::make('name')->required(),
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
    ->columnSpanFull()
            ]);
    }
}
