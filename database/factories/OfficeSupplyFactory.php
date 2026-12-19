<?php

namespace Database\Factories;

use App\Models\OfficeSupply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficeSupply>
 */
class OfficeSupplyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'opening_stock' => 20,
            'purchased_quantity' => 0,
            'unit' => 'pcs',
            'storage_location' => 'Main store',
            'notes' => null,
        ];
    }
}
