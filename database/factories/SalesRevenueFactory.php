<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\SalesRevenue;
use App\Models\User;
use App\Services\VatCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesRevenue>
 */
class SalesRevenueFactory extends Factory
{
    public function definition(): array
    {
        $gross = number_format(fake()->numberBetween(100, 500000) / 100, 2, '.', '');

        return [
            'branch_id' => Branch::factory(),
            'customer_id' => Customer::factory(),
            'entry_date' => fake()->dateTimeBetween('-30 days')->format('Y-m-d'),
            'order_status' => 'Completed',
            'payment_method' => 'Cash',
            'description' => fake()->sentence(4),
            'invoice_no' => fake()->unique()->numerify('INV-######'),
            'gross_amount' => $gross,
            'discount' => '0.00',
            'vat_rate' => 12,
            'vat_type' => 'Vatable Sales',
            'created_by' => User::factory(),
        ];
    }

    /**
     * Compute the VAT values with the real calculator.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (SalesRevenue $record) {
            $computed = (new VatCalculator)->calculate(
                (string) $record->gross_amount,
                (string) $record->discount,
                (int) $record->vat_rate,
            );

            $record->forceFill($computed);
        });
    }
}
