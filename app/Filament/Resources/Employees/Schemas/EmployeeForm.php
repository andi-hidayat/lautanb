<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\OfficeLocation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('company')
                    ->options([
                        'lba' => 'PT Lautan Berkah Amanah',
                        'lbi' => 'PT Lautan Berkah Internasional',
                    ])
                    ->default('lbi')
                    ->required(),
                Select::make('additional_companies')
                    ->label('Perusahaan Tambahan (Perangkapan)')
                    ->multiple()
                    ->options([
                        'lbi' => 'PT Lautan Berkah Internasional (LBI)',
                        'lba' => 'PT Lautan Berkah Amanah (LBA)',
                    ])
                    ->helperText('Pilih jika karyawan merangkap di perusahaan lain (misal struktural LBI tetapi juga bertugas/approval di LBA).'),
                Select::make('role')
                    ->options([
                        'user' => 'User',
                        'admin' => 'Admin',
                        'superadmin' => 'Superadmin',
                    ])
                    ->default('user')
                    ->required(),
                Select::make('position')
                    ->label('Position')
                    ->options([
                        'Non-Staff' => 'Non-Staff',
                        'staff' => 'Staff',
                        'senior_staff' => 'Senior Staff',
                        'supervisor' => 'Supervisor',
                        'assistant_manager' => 'Assistant Manager',
                        'manager' => 'Manager',
                        'senior_manager' => 'Senior Manager',
                        'general_manager' => 'General Manager',
                        'vice_president' => 'Vice President',
                        'director' => 'Director',
                        'president_director' => 'President Director',
                        'commissioner' => 'Commissioner',
                    ])
                    ->default(null),
                Select::make('division')
                    ->options([
                        'finance' => 'Finance',
                        'accounting' => 'Accounting',
                        'hr' => 'HR',
                        'ga' => 'GA',
                        'it' => 'IT',
                        'legal' => 'Legal',
                        'marketing' => 'Marketing',
                        'sales' => 'Sales',
                        'secretary' => 'Secretary',
                        'personal_assistant' => 'Personal Assistant',
                        'logistic' => 'Logistic',
                        'hse' => 'HSE',
                        'operational' => 'Operational',
                        'operational_fleet' => 'Operational Fleet',
                        'crewing' => 'Crewing',
                        'ops_crw' => 'Operations and Crewing',
                        'procurement' => 'Procurement',
                        'auditor' => 'Auditor',
                        'technical' => 'Technical',
                        'bod' => 'BOD',
                    ]),
                Select::make('additional_divisions')
                    ->label('Divisi Tambahan (Perangkapan)')
                    ->multiple()
                    ->options([
                        'finance' => 'Finance',
                        'accounting' => 'Accounting',
                        'hr' => 'HR',
                        'ga' => 'GA',
                        'it' => 'IT',
                        'legal' => 'Legal',
                        'marketing' => 'Marketing',
                        'sales' => 'Sales',
                        'secretary' => 'Secretary',
                        'personal_assistant' => 'Personal Assistant',
                        'logistic' => 'Logistic',
                        'hse' => 'HSE',
                        'operational' => 'Operational',
                        'operational_fleet' => 'Operational Fleet',
                        'crewing' => 'Crewing',
                        'ops_crw' => 'Operations and Crewing',
                        'procurement' => 'Procurement',
                        'auditor' => 'Auditor',
                        'technical' => 'Technical',
                        'bod' => 'BOD',
                    ])
                    ->helperText('Pilih jika karyawan merangkap di divisi lain (misal HR merangkap GA, atau Operational merangkap Crewing).'),
                Section::make('Data Pribadi')->columns(2)->schema([
                    TextInput::make('nik')->label('NIK')->maxLength(50)->unique(ignoreRecord: true),
                    TextInput::make('birth_place')->label('Tempat Lahir')->maxLength(255),
                    DatePicker::make('birth_date')->label('Tanggal Lahir')->native(false),
                    Select::make('gender')->label('Jenis Kelamin')->options([
                        'Laki-laki' => 'Laki-laki',
                        'Perempuan' => 'Perempuan',
                    ]),
                    Select::make('religion')->label('Agama')->options([
                        'islam' => 'Islam',
                        'katolik' => 'Katolik',
                        'protestan' => 'Protestan',
                        'hindu' => 'Hindu',
                        'budha' => 'Budha',
                        'konghucu' => 'Konghucu',
                        'penghayat' => 'Kepercayaan Terhadap Tuhan YME',
                    ]),
                    Select::make('marital_status')->label('Status Pernikahan')->options([
                        'belum_kawin' => 'Belum Menikah',
                        'kawin' => 'Menikah',
                        'cerai' => 'Cerai',
                    ]),
                    TextInput::make('phone')->label('Telepon')->maxLength(20),
                    Textarea::make('address')->label('Alamat')->columnSpanFull(),
                    FileUpload::make('photo')->label('Foto')->image()->directory('photos')->disk('public')->columnSpanFull(),
                ]),
                Section::make('Data Kepegawaian')->columns(2)->schema([
                    Select::make('employment_status')->label('Status Kepegawaian')->options([
                        'Aktif' => 'Aktif',
                        'Nonaktif' => 'Nonaktif',
                    ]),
                    Select::make('employment_type')->label('Jenis Ikatan Kerja')->options([
                        'daily_worker' => 'Pekerja Harian',
                        'contract' => 'Kontrak',
                        'intern' => 'Magang',
                        'permanent' => 'Tetap',
                    ]),
                    Select::make('office_location_id')->label('Lokasi Kantor')
                        ->options(fn () => OfficeLocation::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TextInput::make('basic_salary')->label('Gaji Pokok')->numeric()->prefix('Rp')->default(0),
                    TextInput::make('fixed_allowance')->label('Tunjangan Tetap')->numeric()->prefix('Rp')->default(0),
                ]),
            ]);
    }
}
