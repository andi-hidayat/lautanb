<?php

namespace App\Filament\Resources\OfficeSupplyRequests\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficeSupplyRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('office_supply_id')
                    ->label('Nama Barang')
                    ->relationship('officeSupply', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('quantity')
                    ->label('Qty')
                    ->numeric()
                    ->minValue(0.01)
                    ->step('0.01')
                    ->rules(['decimal:0,2'])
                    ->required(),

                TextInput::make('location')
                    ->label('Lokasi')
                    ->required()
                    ->maxLength(255),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
