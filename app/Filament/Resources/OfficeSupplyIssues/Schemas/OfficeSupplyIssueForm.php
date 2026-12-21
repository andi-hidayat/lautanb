<?php

namespace App\Filament\Resources\OfficeSupplyIssues\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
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
                Repeater::make('items')
                    ->label('Daftar Pengeluaran Barang ATK')
                    ->table([
                        TableColumn::make('Nama Barang')
                            ->markAsRequired()
                            ->width('22%'),
                        TableColumn::make('Lokasi')
                            ->markAsRequired()
                            ->width('16%'),
                        TableColumn::make('Qty')
                            ->markAsRequired()
                            ->width('9%'),
                        TableColumn::make('Nama Pengguna')
                            ->markAsRequired()
                            ->width('18%'),
                        TableColumn::make('Perusahaan')
                            ->markAsRequired()
                            ->width('13%'),
                        TableColumn::make('Keperluan')
                            ->markAsRequired()
                            ->width('22%'),
                    ])
                    ->schema([
                        Select::make('office_supply_id')
                            ->relationship('officeSupply', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        TextInput::make('location')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('quantity')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('user_name')
                            ->default(fn (): ?string => auth()->user()?->name)
                            ->readOnly()
                            ->maxLength(255),
                        Select::make('company')
                            ->options([
                                'lbi' => 'LBI',
                                'lba' => 'LBA',
                            ])
                            ->required(),
                        Textarea::make('reason')
                            ->required()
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
