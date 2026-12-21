<?php

namespace App\Filament\Resources\OfficeSupplyRequests\Schemas;

use App\Filament\Resources\OfficeSupplies\Schemas\OfficeSupplyForm;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficeSupplyRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Repeater::make('items')
                    ->label('Daftar Permintaan Barang ATK')
                    ->table([
                        TableColumn::make('Nama Barang')
                            ->markAsRequired()
                            ->width('25%'),
                        TableColumn::make('Qty')
                            ->markAsRequired()
                            ->width('10%'),
                        TableColumn::make('Diajukan Oleh')
                            ->markAsRequired()
                            ->width('20%'),
                        TableColumn::make('Lokasi')
                            ->markAsRequired()
                            ->width('18%'),
                        TableColumn::make('Catatan')
                            ->width('27%'),
                    ])
                    ->schema([
                        OfficeSupplyForm::supplySelect(),
                        TextInput::make('quantity')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('user_name')
                            ->default(fn (): ?string => auth()->user()?->name)
                            ->readOnly()
                            ->maxLength(255),
                        TextInput::make('location')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('notes')
                            ->rows(1)
                            ->extraInputAttributes([
                                'class' => 'resize-y',
                                'style' => 'min-height: 2.25rem;',
                            ]),
                    ])
                    ->addActionLabel('Tambah Barang')
                    ->defaultItems(1)
                    ->columnSpanFull(),
            ]);
    }
}
