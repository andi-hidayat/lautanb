<?php

namespace App\Filament\Resources\Attendances\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AttendancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('nik')->label('NIK')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('check_in')->label('Masuk')->time('H:i'),
                TextColumn::make('check_in_location_type')->label('Lokasi Masuk')->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? ucfirst($state) : '-'),
                TextColumn::make('check_out')->label('Pulang')->time('H:i')->placeholder('-'),
                TextColumn::make('check_out_location_type')->label('Lokasi Pulang')->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? ucfirst($state) : '-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('check_in_location_type')->label('Lokasi Masuk')
                    ->options(['kantor' => 'Kantor', 'lapangan' => 'Lapangan']),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
