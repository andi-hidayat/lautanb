<?php

namespace App\Filament\Resources\SalarySlips\Tables;

use App\Filament\Resources\SalarySlips\SalarySlipResource;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SalarySlipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('pay_period')
                    ->label('Periode Gaji')
                    ->sortable(),
                TextColumn::make('uploader.employee.name')
                    ->label('Diunggah Oleh'),
                TextColumn::make('created_at')
                    ->label('Tanggal Unggah')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                SalarySlipResource::downloadAction(),
                EditAction::make(),
            ])
            ->defaultSort('pay_period', 'desc');
    }
}
