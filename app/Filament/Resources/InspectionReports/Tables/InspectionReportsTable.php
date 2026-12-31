<?php

namespace App\Filament\Resources\InspectionReports\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InspectionReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi Singkat')
                    ->limit(80)
                    ->searchable(),
                TextColumn::make('issue_date')
                    ->label('Tanggal Terbit')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('inspection_number')
                    ->label('Report Number')
                    ->searchable(),
                TextColumn::make('document_report_type')
                    ->label('Tipe Laporan')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
