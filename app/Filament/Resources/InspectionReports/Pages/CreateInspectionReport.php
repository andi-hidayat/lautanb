<?php

namespace App\Filament\Resources\InspectionReports\Pages;

use App\Actions\InspectionReports\GenerateInspectionReportNumber;
use App\Filament\Resources\InspectionReports\InspectionReportResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateInspectionReport extends CreateRecord
{
    protected static string $resource = InspectionReportResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $creator = Auth::user();

        if (! $creator instanceof User) {
            throw ValidationException::withMessages([
                'data.inspection_number' => 'Anda harus masuk untuk membuat laporan inspeksi.',
            ]);
        }

        return DB::transaction(function () use ($data, $creator): Model {
            $company = $data['company'] ?? null;
            $division = $data['division'] ?? null;

            if (($company !== null && ! is_string($company)) || ($division !== null && ! is_string($division))) {
                throw ValidationException::withMessages([
                    'data.inspection_number' => 'Perusahaan atau divisi yang dipilih tidak valid.',
                ]);
            }

            unset($data['company'], $data['division']);

            $data['inspection_number'] = app(GenerateInspectionReportNumber::class)
                ->reserve($creator, $company, $division);

            return parent::handleRecordCreation($data);
        });
    }
}
