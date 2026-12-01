<?php

namespace Tests\Feature\SalesRevenue;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class SalesRevenueTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Branch $branch;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->branch = Branch::factory()->create();
        $this->customer = Customer::factory()->create();
    }

    /**
     * A valid form payload. Override fields with $overrides.
     *
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return [
            'customer_id' => $this->customer->id,
            'entry_date' => '2026-12-01',
            'order_status' => 'Completed',
            'payment_method' => 'Cash',
            'description' => 'Dine-in meals',
            'invoice_no' => 'SI-1001',
            'gross_amount' => '2240.00',
            'discount' => '240.00',
            'vat_rate' => 12,
            ...$overrides,
        ];
    }
}
