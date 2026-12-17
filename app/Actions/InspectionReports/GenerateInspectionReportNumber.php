<?php

namespace App\Actions\InspectionReports;

use App\Models\InspectionReportDocumentSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateInspectionReportNumber
{
    public function preview(User $creator, ?string $company = null, ?string $division = null): ?string
    {
        $identity = $this->numberingIdentity($creator, $company, $division);

        if ($identity === null) {
            return null;
        }

        $setting = $this->settingFor(
            $identity['company'],
            $identity['division'],
            $identity['position'],
        )->first();

        if (! $setting) {
            return null;
        }

        $date = now();
        $sequence = $setting->sequence_year === null || $setting->sequence_year === $date->year
            ? $setting->next_number
            : 1;

        return $setting->formatInspectionNumber($sequence, $date->month, $date->year);
    }

    public function reserve(User $creator, ?string $company = null, ?string $division = null): string
    {
        $identity = $this->numberingIdentity($creator, $company, $division);

        if ($identity === null) {
            throw ValidationException::withMessages([
                'data.inspection_number' => 'Perusahaan, divisi, atau jabatan yang dipilih tidak sesuai dengan data inputer.',
            ]);
        }

        return DB::transaction(function () use ($identity): string {
            $setting = $this->settingFor(
                $identity['company'],
                $identity['division'],
                $identity['position'],
            )
                ->lockForUpdate()
                ->first();

            if (! $setting) {
                throw ValidationException::withMessages([
                    'data.inspection_number' => 'Pengaturan nomor inspeksi untuk jabatan dan divisi Anda belum tersedia. Hubungi admin.',
                ]);
            }

            $date = now();
            $sequence = $setting->sequence_year === null || $setting->sequence_year === $date->year
                ? $setting->next_number
                : 1;
            $number = $setting->formatInspectionNumber($sequence, $date->month, $date->year);

            $setting->update([
                'next_number' => $sequence + 1,
                'sequence_year' => $date->year,
            ]);

            return $number;
        });
    }

    /**
     * @return array{company: string, division: string, position: string}|null
     */
    private function numberingIdentity(User $creator, ?string $company, ?string $division): ?array
    {
        $employee = $creator->employee;
        $company ??= $employee?->company;
        $division ??= $employee?->division;
        $position = $employee?->position;

        if (
            ! $employee
            || blank($company)
            || blank($division)
            || blank($position)
            || ! $employee->belongsToCompany($company)
            || ! $employee->belongsToDivision($division)
        ) {
            return null;
        }

        return [
            'company' => $company,
            'division' => $division,
            'position' => $position,
        ];
    }

    /**
     * @return Builder<InspectionReportDocumentSetting>
     */
    private function settingFor(string $company, string $division, string $position): Builder
    {
        return InspectionReportDocumentSetting::query()
            ->where('company', $company)
            ->where('division', $division)
            ->where('position', $position);
    }
}
