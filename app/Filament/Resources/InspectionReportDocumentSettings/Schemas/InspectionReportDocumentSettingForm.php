<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Schemas;

use App\Models\Employee;
use App\Models\PurchaseRequestDocumentSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class InspectionReportDocumentSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company')
                    ->label('Perusahaan')
                    ->options([
                        'lbi' => 'LBI - PT Lautan Berkah Internasional',
                        'lba' => 'LBA - PT Lautan Berkah Amanah',
                    ])
                    ->default(fn (): ?string => auth()->user()?->company ?? 'lbi')
                    ->live()
                    ->required(),

                Select::make('division')
                    ->label('Divisi')
                    ->options(PurchaseRequestDocumentSetting::DIVISIONS)
                    ->live()
                    ->required(),

                Select::make('position')
                    ->label('Jabatan')
                    ->options(fn (Get $get): array => Employee::query()
                        ->where('company', $get('company'))
                        ->where('division', $get('division'))
                        ->whereNotNull('position')
                        ->distinct()
                        ->orderBy('position')
                        ->pluck('position', 'position')
                        ->all())
                    ->searchable()
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                            ->where('company', $get('company'))
                            ->where('division', $get('division')),
                    ),

                TextInput::make('number_prefix')
                    ->label('Prefix Nomor')
                    ->helperText('Nomor dibuat sebagai 001/{prefix}/{bulan Romawi}/{YY}. Sertakan kode perusahaan, divisi, dan jabatan pada prefix.')
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),

                TextInput::make('next_number')
                    ->label('Nomor Urut Berikutnya')
                    ->integer()
                    ->minValue(1)
                    ->required()
                    ->default(1),
            ]);
    }
}
