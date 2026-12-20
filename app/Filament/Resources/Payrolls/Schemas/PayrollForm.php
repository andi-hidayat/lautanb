<?php

namespace App\Filament\Resources\Payrolls\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PayrollForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Payroll')->columns(2)->schema([
                Select::make('user_id')
                    ->label('Karyawan')
                    ->options(fn () => User::query()->with('employee')->get()->sortBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('period')->label('Periode (YYYY-MM)')->placeholder('2026-07')->required()->maxLength(7),
                Select::make('status')->label('Status')->options([
                    'draft' => 'Draft',
                    'approved' => 'Approved',
                    'paid' => 'Paid',
                ])->default('draft')->required(),
                DatePicker::make('payment_date')->label('Tanggal Bayar')->native(false)->nullable(),
            ]),
            Section::make('Pendapatan')->columns(2)->schema([
                TextInput::make('basic_salary')->label('Gaji Pokok')->numeric()->prefix('Rp')->default(0)->required(),
                TextInput::make('allowances')->label('Tunjangan')->numeric()->prefix('Rp')->default(0)->required(),
                TextInput::make('overtime_pay')->label('Lembur')->numeric()->prefix('Rp')->default(0),
                TextInput::make('bonus')->label('Bonus/THR')->numeric()->prefix('Rp')->default(0),
            ]),
            Section::make('Potongan & Total')->columns(2)->schema([
                TextInput::make('unpaid_leave_deduction')->label('Potongan Unpaid Leave')->numeric()->prefix('Rp')->default(0),
                TextInput::make('bpjs_health_deduction')->label('BPJS Kesehatan')->numeric()->prefix('Rp')->default(0),
                TextInput::make('bpjs_employment_deduction')->label('BPJS Ketenagakerjaan')->numeric()->prefix('Rp')->default(0),
                TextInput::make('tax_deduction')->label('PPh 21')->numeric()->prefix('Rp')->default(0),
                TextInput::make('gross_salary')->label('Gaji Kotor')->numeric()->prefix('Rp')->default(0)->required(),
                TextInput::make('total_deductions')->label('Total Potongan')->numeric()->prefix('Rp')->default(0)->required(),
                TextInput::make('net_salary')->label('Gaji Bersih')->numeric()->prefix('Rp')->default(0)->required(),
            ]),
        ]);
    }
}
