<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\SignaturePosition;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label('Name'),
                TextEntry::make('company')
                    ->label('Company')
                    ->badge(),
                TextEntry::make('additional_companies')
                    ->label('Perusahaan Tambahan')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('email')
                    ->label('Email address'),
                TextEntry::make('nik')
                    ->label('NIK')
                    ->placeholder('-'),
                TextEntry::make('birth_date')
                    ->label('Tanggal Lahir')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextEntry::make('gender')
                    ->label('Jenis Kelamin')
                    ->placeholder('-'),
                TextEntry::make('phone')
                    ->label('Telepon')
                    ->placeholder('-'),
                TextEntry::make('address')
                    ->label('Alamat')
                    ->columnSpanFull()
                    ->placeholder('-'),
                TextEntry::make('status')
                    ->label('Status Kepegawaian')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('officeLocation.name')
                    ->label('Lokasi Kantor')
                    ->placeholder('-'),
                TextEntry::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->money('IDR'),
                TextEntry::make('fixed_allowance')
                    ->label('Tunjangan Tetap')
                    ->money('IDR'),
                TextEntry::make('role')
                    ->label('Role')
                    ->badge(),
                TextEntry::make('position')
                    ->label('Position')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? SignaturePosition::tryFrom($state)?->getLabel() : null)
                    ->color(fn (?string $state): string => filled($state) ? (SignaturePosition::tryFrom($state)?->getColor() ?? 'gray') : 'gray'),
                TextEntry::make('division')
                    ->label('Division')
                    ->badge(),
                TextEntry::make('additional_divisions')
                    ->label('Divisi Tambahan')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label('Created at')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->label('Updated at')
                    ->dateTime(),
            ]);
    }
}
