<?php

namespace App\Filament\Resources\Employees\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employment_status')
                    ->label('Status Kepegawaian')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Nonaktif' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('employment_type')
                    ->label('Jenis Ikatan Kerja')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'daily_worker' => 'Pekerja Harian',
                        'contract' => 'Kontrak',
                        'intern' => 'Magang',
                        'permanent' => 'Tetap',
                        default => $state,
                    })
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('officeLocation.name')
                    ->label('Lokasi Kantor')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('role')
                    ->badge(),
                TextColumn::make('company')
                    ->badge(),
                TextColumn::make('additional_companies')
                    ->label('Perusahaan Tambahan')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('position')
                    ->label('Position')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? str($state)->replace('_', ' ')->title()->value() : null),
                TextColumn::make('division')
                    ->badge(),
                TextColumn::make('additional_divisions')
                    ->label('Divisi Tambahan')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.id')
                    ->label('Akun')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Exist' : 'Not Exist')
                    ->color(fn ($state): string => $state ? 'success' : 'gray'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
