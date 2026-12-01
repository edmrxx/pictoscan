<?php

namespace Database\Factories;

use App\Models\BusinessAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessAccount>
 */
class BusinessAccountFactory extends Factory
{
    public function definition(): array
    {
        $company = fake()->unique()->company();

        return [
            'client_name' => $company,
            'business_name' => $company.' Trading',
            'is_active' => true,
        ];
    }
}
