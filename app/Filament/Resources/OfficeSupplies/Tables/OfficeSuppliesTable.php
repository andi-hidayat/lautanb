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
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('purchased_quantity')
                    ->label('Pembelian')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('issues_sum_quantity')
                    ->label('Penggunaan')
                    ->state(fn (OfficeSupply $record): float => (float) ($record->issues_sum_quantity ?? 0))
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('remaining_stock')
                    ->label('Sisa')
                    ->state(fn (OfficeSupply $record): float => (
                        (
                            (int) round((float) $record->opening_stock * 100)
                            + (int) round((float) $record->purchased_quantity * 100)
                            - (int) round((float) ($record->issues_sum_quantity ?? 0) * 100)
                        ) / 100
                    ))
                    ->numeric(decimalPlaces: 2),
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
