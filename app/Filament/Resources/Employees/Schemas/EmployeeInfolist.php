<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. Header profil: foto + nama + ringkasan cepat
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        Flex::make([
                            ImageEntry::make('photo')
                                ->hiddenLabel()
                                ->disk('public')
                                ->circular()
                                ->imageSize(110)
                                ->grow(false),

                            Grid::make([
                                'default' => 1,
                                'sm' => 2,
                                'xl' => 4,
                            ])
                                ->schema([
                                    TextEntry::make('name')
                                        ->label('Nama Lengkap')
                                        ->weight(FontWeight::Bold)
                                        ->size('lg'),

                                    TextEntry::make('employment_status')
                                        ->label('Status Kepegawaian')
                                        ->badge()
                                        ->color(fn (?string $state): string => match ($state) {
                                            'Aktif' => 'success',
                                            'Nonaktif' => 'danger',
                                            default => 'gray',
                                        })
                                        ->placeholder('-'),

                                    TextEntry::make('employment_type')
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
                                        ->placeholder('-'),

                                    TextEntry::make('officeLocation.name')
                                        ->label('Lokasi Kantor')
                                        ->icon('heroicon-m-map-pin')
                                        ->placeholder('-'),

                                    TextEntry::make('email')
                                        ->label('Email')
                                        ->icon('heroicon-m-envelope')
                                        ->copyable()
                                        ->columnSpan(['sm' => 2]),

                                    TextEntry::make('phone')
                                        ->label('Telepon')
                                        ->icon('heroicon-m-phone')
                                        ->copyable()
                                        ->placeholder('-'),
                                ]),
                        ])->from('md'),
                    ]),

                // 2. Data pribadi & kontak
                Section::make('Identitas & Kontak')
                    ->icon('heroicon-m-user')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('nik')
                            ->label('NIK')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('birth_place')
                            ->label('Tempat Lahir')
                            ->placeholder('-'),

                        TextEntry::make('birth_date')
                            ->label('Tanggal Lahir')
                            ->date('d M Y')
                            ->placeholder('-'),

                        TextEntry::make('gender')
                            ->label('Jenis Kelamin')
                            ->placeholder('-'),

                        TextEntry::make('religion')
                            ->label('Agama')
                            ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                                'islam' => 'Islam',
                                'katolik' => 'Katolik',
                                'protestan' => 'Protestan',
                                'hindu' => 'Hindu',
                                'budha' => 'Budha',
                                'konghucu' => 'Konghucu',
                                'penghayat' => 'Kepercayaan Terhadap Tuhan YME',
                                default => $state,
                            })
                            ->placeholder('-'),

                        TextEntry::make('marital_status')
                            ->label('Status Pernikahan')
                            ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                                'belum_kawin' => 'Belum Menikah',
                                'kawin' => 'Menikah',
                                'cerai' => 'Cerai',
                                default => $state,
                            })
                            ->placeholder('-'),

                        TextEntry::make('address')
                            ->label('Alamat')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ]),

                // 3. Penempatan perusahaan & divisi
                Section::make('Penempatan & Organisasi')
                    ->icon('heroicon-m-building-office-2')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('company')
                            ->label('Perusahaan Utama')
                            ->badge(),

                        TextEntry::make('additional_companies')
                            ->label('Perusahaan Tambahan')
                            ->badge()
                            ->separator(',')
                            ->placeholder('-'),

                        TextEntry::make('division')
                            ->label('Divisi Utama')
                            ->badge(),

                        TextEntry::make('additional_divisions')
                            ->label('Divisi Tambahan')
                            ->badge()
                            ->separator(',')
                            ->placeholder('-'),

                        TextEntry::make('role')
                            ->label('Role')
                            ->badge()
                            ->color('warning'),

                        TextEntry::make('position')
                            ->label('Jabatan / Posisi')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): ?string => filled($state)
                                ? str($state)->replace('_', ' ')->title()->value()
                                : null)
                            ->placeholder('-'),
                    ]),

                // 4. Kompensasi
                Section::make('Kompensasi')
                    ->description('Informasi gaji pokok dan tunjangan tetap')
                    ->icon('heroicon-m-banknotes')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('basic_salary')
                            ->label('Gaji Pokok')
                            ->money('IDR', locale: 'id')
                            ->weight(FontWeight::SemiBold),

                        TextEntry::make('fixed_allowance')
                            ->label('Tunjangan Tetap')
                            ->money('IDR', locale: 'id')
                            ->weight(FontWeight::SemiBold),
                    ]),

                // 5. Audit / metadata (collapse)
                Section::make('Riwayat Sistem')
                    ->icon('heroicon-m-clock')
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Dibuat pada')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Terakhir diperbarui')
                            ->dateTime('d M Y H:i'),
                    ]),
            ]);
    }
}
