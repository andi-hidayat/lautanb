<?php

namespace App\Filament\Resources\OfficeSupplies\Tables;

use App\Models\OfficeSupply;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficeSuppliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('opening_stock')
                    ->label('Stok Awal')
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('purchased_quantity')
                    ->label('Pembelian')
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('issues_sum_quantity')
                    ->label('Penggunaan')
                    ->state(fn (OfficeSupply $record): int => (int) ($record->issues_sum_quantity ?? 0))
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('remaining_stock')
                    ->label('Sisa')
                    ->state(fn (OfficeSupply $record): int => (
                        (int) $record->opening_stock
                        + (int) $record->purchased_quantity
                        - (int) ($record->issues_sum_quantity ?? 0)
                    ))
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('unit')
                    ->label('Satuan'),
                TextColumn::make('storage_location')
                    ->label('Lokasi Penyimpanan')
                    ->searchable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(40),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
