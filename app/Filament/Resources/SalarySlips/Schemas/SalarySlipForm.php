<?php

namespace App\Filament\Resources\SalarySlips\Schemas;

use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class SalarySlipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Karyawan')
                    ->relationship(
                        'user',
                        'email',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->with('employee'),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (User $record): string => $record->employee?->name ?? $record->email,
                    )
                    ->searchable()
                    ->required()
                    ->live(),

                TextInput::make('pay_period')
                    ->label('Periode Gaji (YYYY-MM)')
                    ->placeholder('2026-12')
                    ->required()
                    ->maxLength(7)
                    ->regex('/^\d{4}-(0[1-9]|1[0-2])$/')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('user_id', $get('user_id')),
                    ),

                FileUpload::make('file_path')
                    ->label('Slip Gaji (PDF)')
                    ->helperText('Unggah file PDF, maksimal 10 MB.')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(10240)
                    ->disk('local')
                    ->visibility('private')
                    ->directory('salary-slips')
                    ->preventFilePathTampering(
                        allowFilePathUsing: fn (string $file): bool => str_starts_with($file, 'salary-slips/'),
                    )
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
