<?php

namespace App\Filament\Resources\Attendances\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Absensi')->columns(2)->schema([
                TextInput::make('nik')->label('NIK')->required()->maxLength(50),
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
                TimePicker::make('check_in')->label('Check In')->seconds(false),
                Select::make('check_in_location_type')->label('Tipe Lokasi Check In')
                    ->options(['kantor' => 'Kantor', 'lapangan' => 'Lapangan'])->nullable(),
                TextInput::make('check_in_coordinate')->label('Koordinat Check In')->maxLength(255),
                TimePicker::make('check_out')->label('Check Out')->seconds(false),
                Select::make('check_out_location_type')->label('Tipe Lokasi Check Out')
                    ->options(['kantor' => 'Kantor', 'lapangan' => 'Lapangan'])->nullable(),
                TextInput::make('check_out_coordinate')->label('Koordinat Check Out')->maxLength(255),
            ]),
        ]);
    }
}
