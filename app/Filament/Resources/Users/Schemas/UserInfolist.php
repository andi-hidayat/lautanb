<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\SignaturePosition;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. Header akun & identitas cepat
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        Flex::make([
                            ImageEntry::make('employee.photo')
                                ->hiddenLabel()
                                ->circular()
                                ->imageSize(110)
                                ->defaultImageUrl(url('/images/default-avatar.png'))
                                ->grow(false),

                            Grid::make([
                                'default' => 1,
                                'sm' => 2,
                                'xl' => 3,
                            ])
                                ->schema([
                                    TextEntry::make('employee.name')
                                        ->label('Nama Lengkap')
                                        ->weight(FontWeight::Bold)
                                        ->size('lg')
                                        ->placeholder('-'),

                                    TextEntry::make('email')
                                        ->label('Email Address')
                                        ->icon('heroicon-m-envelope')
                                        ->copyable(),

                                    TextEntry::make('employee.division')
                                        ->label('Division')
                                        ->badge()
                                        ->placeholder('-'),
                                ]),
                        ])->from('md'),
                    ]),

                // 2. Role & jabatan
                Section::make('Jabatan & Akses')
                    ->icon('heroicon-m-identification')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('employee.role')
                            ->label('Role')
                            ->badge()
                            ->color('warning')
                            ->placeholder('-'),

                        TextEntry::make('employee.position')
                            ->label('Position')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): ?string => filled($state)
                                ? SignaturePosition::tryFrom($state)?->getLabel()
                                : null)
                            ->color(fn (?string $state): string => filled($state)
                                ? (SignaturePosition::tryFrom($state)?->getColor() ?? 'gray')
                                : 'gray')
                            ->placeholder('-'),
                    ]),

                // 3. Tanda tangan digital
                Section::make('Tanda Tangan')
                    // ->description('Digunakan untuk kebutuhan dokumen & approval')
                    ->icon('heroicon-m-pencil-square')
                    ->schema([
                        ImageEntry::make('signature_path')
                            ->label('Signature')
                            ->disk('local')
                            ->placeholder('No signature uploaded')
                            ->imageHeight(80),
                    ]),

                // 4. Audit / metadata
                Section::make('Riwayat Sistem')
                    ->icon('heroicon-m-clock')
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Created at')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Updated at')
                            ->dateTime('d M Y H:i'),
                    ]),
            ]);
    }
}
