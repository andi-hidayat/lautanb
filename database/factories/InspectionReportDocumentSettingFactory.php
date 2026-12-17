<?php

namespace Database\Factories;

use App\Models\InspectionReportDocumentSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InspectionReportDocumentSetting>
 */
class InspectionReportDocumentSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
            'number_prefix' => 'INS/LBI/FIN/STAFF',
            'next_number' => 1,
            'sequence_year' => null,
        ];
    }
}
