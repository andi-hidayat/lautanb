<?php

namespace App\Filament\Resources\LeaveRequests\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaveRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        $leaveTypes = [
            'annual_leave' => 'Cuti Tahunan',
            'unpaid_leave' => 'Cuti Diluar Tanggungan',
            'sick_leave' => 'Sakit',
            'marriage_leave' => 'Cuti Menikah',
            'child_marriage_leave' => 'Cuti Anak Menikah',
            'child_circumcision_leave' => 'Cuti Khitanan Anak',
            'maternity_leave' => 'Cuti Melahirkan',
            'miscarriage_leave' => 'Cuti Keguguran',
            'paternity_leave' => 'Cuti Istri Melahirkan',
            'paternity_miscarriage_leave' => 'Cuti Istri Keguguran',
            'bereavement_spouse' => 'Duka (Pasangan)',
            'bereavement_immediate' => 'Duka (Keluarga Inti)',
            'bereavement_household' => 'Duka (Serumah)',
            'hajj_pilgrimage' => 'Ibadah Haji',
            'late_arrival' => 'Terlambat Datang',
            'early_departure' => 'Pulang Cepat',
        ];

        $approvalStatuses = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ];

        return $schema->components([
            Section::make('Pengajuan Cuti')->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
                Select::make('leave_type')->label('Jenis Cuti')->options($leaveTypes)->required(),
                TextInput::make('duration_days')->label('Durasi (hari)')->numeric()->required()->minValue(1),
                DatePicker::make('start_date')->label('Mulai')->required()->native(false),
                DatePicker::make('end_date')->label('Sampai')->required()->native(false),
                TextInput::make('line_manager_name')->label('Atasan Langsung')->required()->maxLength(255),
                Textarea::make('reason')->label('Alasan')->required()->columnSpanFull(),
                FileUpload::make('medical_certificate')->label('Surat Sakit')->directory('medical_certificates')->disk('public')->nullable(),
                FileUpload::make('supporting_document')->label('Dokumen Pendukung')->directory('supporting_documents')->disk('public')->nullable(),
            ]),
            Section::make('Status Persetujuan')->columns(2)->schema([
                Select::make('hr_status')->label('HR')->options($approvalStatuses)->default('pending')->required(),
                Select::make('manager_status')->label('Manager')->options($approvalStatuses)->default('pending')->required(),
                Select::make('director_status')->label('Director')->options($approvalStatuses)->default('pending')->required(),
                Select::make('final_status')->label('Status Final')->options($approvalStatuses)->default('pending')->required(),
            ]),
        ]);
    }
}
