<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->safeEmail(),
            'name' => fake()->name(),
            'leave_type' => 'annual_leave',
            'duration_days' => fake()->numberBetween(1, 12),
            'start_date' => fake()->date(),
            'end_date' => fake()->date(),
            'reason' => fake()->sentence(),
            'line_manager_name' => fake()->name(),
            'hr_status' => 'pending',
            'manager_status' => 'pending',
            'director_status' => 'pending',
            'final_status' => 'pending',
        ];
    }
}
