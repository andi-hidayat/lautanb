<?php

namespace App\Filament\Resources\OfficeSupplyIssues\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficeSupplyIssueForm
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

                Textarea::make('reason')
                    ->label('Keperluan')
                    ->required()
                    ->rows(3),

                TextInput::make('user_name')
                    ->label('Nama Pengguna')
                    ->required()
                    ->maxLength(255),

                TextInput::make('location')
                    ->label('Lokasi')
                    ->required()
                    ->maxLength(255),

                Select::make('company')
                    ->label('Perusahaan Pemakai')
                    ->options([
                        'lbi' => 'LBI',
                        'lba' => 'LBA',
                    ])
                    ->required(),
            ]);
    }
}
