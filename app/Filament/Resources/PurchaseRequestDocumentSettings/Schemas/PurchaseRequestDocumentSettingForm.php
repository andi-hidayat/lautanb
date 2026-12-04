<?php

namespace App\Filament\Resources\PurchaseRequestDocumentSettings\Schemas;

use App\Models\PurchaseRequestDocumentSetting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PurchaseRequestDocumentSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company')
                    ->label('Company')
                    ->options([
                        'lbi' => 'LBI - PT Lautan Berkah Internasional',
                        'lba' => 'LBA - PT Lautan Berkah Amanah',
                    ])
                    ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                    ->required(),
                Select::make('division')
                    ->label('Division')
                    ->options(PurchaseRequestDocumentSetting::DIVISIONS)
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('company', $get('company')),
                    ),
                TextInput::make('document_number')
                    ->label('Doc. Number')
                    ->required()
                    ->maxLength(255),
                TextInput::make('revision_number')
                    ->label('Revision Number')
                    ->required()
                    ->maxLength(255),
                DatePicker::make('effective_date')
                    ->label('Effective Date')
                    ->required(),
                TextInput::make('number_prefix')
                    ->label('Legacy Purchase Request Number Prefix')
                    ->helperText('Dipertahankan untuk kompatibilitas data lama. Nomor baru dibuat otomatis, contoh 046/LBI/PRC/IX/26.')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(64),
                TextInput::make('service_order_next_number')
                    ->label('Next Service Order Number')
                    ->helperText('Nomor berikutnya untuk Service Order pada perusahaan dan divisi ini. Sequence kembali ke 001 pada tahun baru; tahun sequence terakhir ditampilkan di daftar.')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->default(1),
            ]);
    }
}
