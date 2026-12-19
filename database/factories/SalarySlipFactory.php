<?php

namespace Database\Factories;

use App\Models\SalarySlip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalarySlip>
 */
class SalarySlipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pay_period' => now()->format('Y-m'),
            'file_path' => 'salary-slips/sample.pdf',
            'uploaded_by' => null,
        ];
    }
}
