<?php

namespace Database\Factories;

use App\Models\Payroll;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payroll>
 */
class PayrollFactory extends Factory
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
            'period' => fake()->unique()->date('Y-m'),
            'basic_salary' => fake()->numberBetween(5_000_000, 15_000_000),
            'allowances' => fake()->numberBetween(0, 2_000_000),
            'overtime_pay' => 0,
            'bonus' => 0,
            'tax_deduction' => 0,
            'bpjs_health_deduction' => 0,
            'bpjs_employment_deduction' => 0,
            'unpaid_leave_deduction' => 0,
            'gross_salary' => fake()->numberBetween(5_000_000, 17_000_000),
            'total_deductions' => 0,
            'net_salary' => fake()->numberBetween(5_000_000, 17_000_000),
            'status' => 'draft',
            'payment_date' => null,
        ];
    }
}
