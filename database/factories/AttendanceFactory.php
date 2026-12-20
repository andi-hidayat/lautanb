<?php

namespace Database\Factories;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => fake()->numerify('################'),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'check_in' => fake()->time('H:i'),
            'check_in_location_type' => 'kantor',
            'check_in_coordinate' => null,
            'check_out' => fake()->time('H:i'),
            'check_out_location_type' => 'kantor',
            'check_out_coordinate' => null,
        ];
    }
}
