<?php

namespace Database\Factories;

use App\Models\OfficeSupply;
use App\Models\OfficeSupplyIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficeSupplyIssue>
 */
class OfficeSupplyIssueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'office_supply_id' => OfficeSupply::factory(),
            'quantity' => 1,
            'reason' => fake()->sentence(),
            'user_name' => fake()->name(),
            'location' => 'Jakarta',
            'company' => 'lbi',
            'issued_by' => null,
        ];
    }
}
