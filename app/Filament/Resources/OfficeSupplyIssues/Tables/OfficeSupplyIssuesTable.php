<?php

namespace App\Filament\Resources\OfficeSupplyIssues\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficeSupplyIssuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('officeSupply.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Qty')
                    ->numeric(decimalPlaces: 0),
                TextColumn::make('reason')
                    ->label('Keperluan')
                    ->limit(50),
                TextColumn::make('user_name')
                    ->label('Nama Pengguna')
                    ->searchable(),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable(),
                TextColumn::make('company')
                    ->label('Perusahaan Pemakai')
                    ->formatStateUsing(fn (?string $state): string => strtoupper($state ?? '')),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
