<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InspectionReportDocumentSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->searchable(),
                TextColumn::make('division')
                    ->label('Divisi')
                    ->searchable(),
                TextColumn::make('position')
                    ->label('Jabatan')
                    ->searchable(),
                TextColumn::make('number_prefix')
                    ->label('Prefix Nomor')
                    ->searchable(),
                TextColumn::make('next_number')
                    ->label('Nomor Berikutnya'),
                TextColumn::make('sequence_year')
                    ->label('Tahun Sequence'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
