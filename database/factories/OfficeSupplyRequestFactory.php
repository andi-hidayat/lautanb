<?php

namespace Database\Factories;

use App\Models\OfficeSupply;
use App\Models\OfficeSupplyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficeSupplyRequest>
 */
class OfficeSupplyRequestFactory extends Factory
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
            'location' => 'Jakarta',
            'notes' => null,
            'requested_by' => User::factory(),
            'status' => OfficeSupplyRequest::STATUS_PENDING,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
