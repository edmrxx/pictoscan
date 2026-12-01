<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BusinessAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_account_id' => BusinessAccount::factory(),
            'address' => fake()->unique()->streetAddress().', '.fake()->city(),
            'is_active' => true,
        ];
    }
}
