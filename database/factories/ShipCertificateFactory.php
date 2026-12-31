<?php

namespace Database\Factories;

use App\Models\ShipCertificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipCertificate>
 */
class ShipCertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ship_name' => fake()->words(2, true),
            'ship_type' => fake()->randomElement(['Tugboat', 'Cargo', 'Landing Craft']),
            'company' => fake()->randomElement(['lbi', 'lba']),
            'certificate_cost' => fake()->numberBetween(500000, 10000000),
            'issued_at' => fake()->dateTimeBetween('-1 year', '-1 month'),
            'expires_at' => fake()->dateTimeBetween('+1 month', '+2 years'),
        ];
    }
}
