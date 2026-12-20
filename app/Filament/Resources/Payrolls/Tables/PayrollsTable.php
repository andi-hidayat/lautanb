<?php

namespace App\Filament\Resources\Payrolls\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period')->label('Periode')->sortable()->searchable(),
                TextColumn::make('user.name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('gross_salary')->label('Gaji Kotor')->money('IDR')->sortable(),
                TextColumn::make('total_deductions')->label('Potongan')->money('IDR'),
                TextColumn::make('net_salary')->label('Gaji Bersih')->money('IDR')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'approved' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('payment_date')->label('Tgl Bayar')->date('d M Y')->placeholder('-'),
            ])
            ->defaultSort('period', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'approved' => 'Approved',
                    'paid' => 'Paid',
                ]),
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
