<?php

namespace App\Filament\Resources\ShipCertificates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ShipCertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('ship_name')
                    ->label('Nama Kapal')
                    ->required()
                    ->maxLength(255),

                TextInput::make('ship_type')
                    ->label('Jenis Kapal')
                    ->required()
                    ->maxLength(255),

                Select::make('company')
                    ->label('Perusahaan')
                    ->options([
                        'lbi' => 'LBI - PT Lautan Berkah Internasional',
                        'lba' => 'LBA - PT Lautan Berkah Amanah',
                    ])
                    ->required(),

                TextInput::make('certificate_cost')
                    ->label('Biaya Sertifikat')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),

                DatePicker::make('issued_at')
                    ->label('Tanggal Terbit Sertifikat')
                    ->required(),

                DatePicker::make('expires_at')
                    ->label('Tanggal Kadaluarsa Sertifikat')
                    ->required()
                    ->after('issued_at'),

                FileUpload::make('attachments')
                    ->label('Lampiran')
                    ->helperText('Unggah gambar atau PDF sertifikat. Maksimal 10 MB per file.')
                    ->multiple()
                    ->disk('local')
                    ->visibility('private')
                    ->directory(fn (): string => 'ship-certificate-attachments/'.Auth::id())
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'application/pdf',
                    ])
                    ->maxSize(10240)
                    ->openable()
                    ->downloadable()
                    ->previewable()
                    ->columnSpanFull(),
            ]);
    }
}
