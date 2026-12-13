<?php

namespace App\Filament\Resources\FreshWaterReports\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FreshWaterReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period_start_date')
                    ->label('Dari Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('period_end_date')
                    ->label('Hingga Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('days_count')
                    ->label('Jumlah Hari')
                    ->numeric(),
                TextColumn::make('days_sum_total_usage')
                    ->label('Total Pemakaian (L)')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('issue_date')
                    ->label('Tanggal Terbit')
                    ->dateTime('d M Y H:i'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('period_start_date');
    }
}
