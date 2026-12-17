<?php

namespace App\Models;

use Database\Factories\InspectionReportDocumentSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company',
    'division',
    'position',
    'number_prefix',
    'next_number',
    'sequence_year',
])]
class InspectionReportDocumentSetting extends Model
{
    /** @use HasFactory<InspectionReportDocumentSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
            'sequence_year' => 'integer',
        ];
    }

    public function formatInspectionNumber(int $sequence, int $month, int $year): string
    {
        $romanMonths = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ];

        return sprintf(
            '%03d/%s/%s/%02d',
            $sequence,
            $this->number_prefix,
            $romanMonths[$month],
            $year % 100,
        );
    }
}
