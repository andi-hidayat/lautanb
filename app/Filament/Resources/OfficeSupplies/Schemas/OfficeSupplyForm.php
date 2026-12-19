<?php

namespace App\Filament\Resources\OfficeSupplies\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficeSupplyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Barang')
                    ->required()
                    ->maxLength(255),

                TextInput::make('opening_stock')
                    ->label('Stok Awal')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->rules(['decimal:0,2'])
                    ->default(0)
                    ->required(),

                TextInput::make('purchased_quantity')
                    ->label('Pembelian')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->rules(['decimal:0,2'])
                    ->default(0)
                    ->required(),

                TextInput::make('unit')
                    ->label('Satuan')
                    ->required()
                    ->maxLength(50),

                TextInput::make('storage_location')
                    ->label('Lokasi Penyimpanan')
                    ->required()
                    ->maxLength(255),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
