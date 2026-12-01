<?php

namespace Tests\Feature\SalesRevenue;

use App\Models\Branch;
use App\Models\SalesRevenue;

class SalesRevenueValidationTest extends SalesRevenueTestCase
{
    private function store(array $payload)
    {
        return $this->actingAs($this->user)
            ->from(route('branches.sales-revenue.create', $this->branch))
            ->post(route('branches.sales-revenue.store', $this->branch), $payload);
    }

    public function test_required_fields(): void
    {
        $this->store([])->assertSessionHasErrors([
            'customer_id' => 'Select a customer.',
            'entry_date' => 'Enter the date.',
            'order_status' => 'Select an order status.',
            'payment_method' => 'Select a payment method.',
            'description' => 'Enter a description.',
            'invoice_no' => 'Enter the invoice number.',
            'gross_amount' => 'Enter the gross amount.',
            'vat_rate' => 'Select a VAT rate.',
        ]);

        $this->assertSame(0, SalesRevenue::count());
    }

    public function test_discount_more_than_gross_is_rejected(): void
    {
        $this->store($this->payload(['gross_amount' => '100.00', 'discount' => '100.01']))
            ->assertSessionHasErrors(['discount' => 'The discount cannot be more than the gross amount.']);

        // Large numbers are compared as numbers, not as text.
        $this->store($this->payload(['gross_amount' => '9', 'discount' => '10']))
            ->assertSessionHasErrors('discount');

        $this->assertSame(0, SalesRevenue::count());
    }

    public function test_discount_equal_to_gross_is_allowed(): void
    {
        $this->store($this->payload(['gross_amount' => '500.00', 'discount' => '500']))->assertSessionHasNoErrors();

        $this->assertSame('0.00', SalesRevenue::sole()->total_vat);
    }

    public function test_bad_amounts_are_rejected(): void
    {
        foreach (['-5', 'abc', '12abc', '1.234', '1000000000', '1e5'] as $bad) {
            $this->store($this->payload(['gross_amount' => $bad]))->assertSessionHasErrors('gross_amount');
            $this->store($this->payload(['discount' => $bad]))->assertSessionHasErrors('discount');
        }

        $this->store($this->payload(['gross_amount' => '999,999,999.99', 'discount' => '0']))->assertSessionHasNoErrors();
    }

    public function test_bad_order_status_payment_method_and_vat_rate(): void
    {
        $this->store($this->payload(['order_status' => 'Shipped']))
            ->assertSessionHasErrors(['order_status' => 'Select a valid order status.']);
        $this->store($this->payload(['payment_method' => 'Bitcoin']))
            ->assertSessionHasErrors(['payment_method' => 'Select a valid payment method.']);
        $this->store($this->payload(['vat_rate' => 5]))
            ->assertSessionHasErrors(['vat_rate' => 'Select a valid VAT rate.']);
        $this->store($this->payload(['vat_rate' => '12.5']))
            ->assertSessionHasErrors('vat_rate');

        $this->assertSame(0, SalesRevenue::count());
    }

    public function test_bad_date_customer_and_long_text(): void
    {
        $this->store($this->payload(['entry_date' => '2026-02-30']))->assertSessionHasErrors('entry_date');
        $this->store($this->payload(['customer_id' => 99999]))->assertSessionHasErrors('customer_id');
        $this->store($this->payload(['description' => str_repeat('a', 256)]))->assertSessionHasErrors('description');
        $this->store($this->payload(['invoice_no' => str_repeat('1', 51)]))->assertSessionHasErrors('invoice_no');
    }

    public function test_invoice_no_must_be_unique_in_the_same_branch(): void
    {
        $this->store($this->payload(['invoice_no' => 'SI-500']))->assertSessionHasNoErrors();

        $this->store($this->payload(['invoice_no' => 'SI-500']))
            ->assertSessionHasErrors(['invoice_no' => 'This invoice number already exists in this branch.']);

        $this->assertSame(1, SalesRevenue::count());
    }

    public function test_same_invoice_no_is_allowed_in_another_branch(): void
    {
        $this->store($this->payload(['invoice_no' => 'SI-500']))->assertSessionHasNoErrors();

        $other = Branch::factory()->create();

        $this->actingAs($this->user)
            ->post(route('branches.sales-revenue.store', $other), $this->payload(['invoice_no' => 'SI-500']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, SalesRevenue::count());
    }

    public function test_same_invoice_no_is_allowed_after_soft_delete(): void
    {
        $this->store($this->payload(['invoice_no' => 'SI-500']))->assertSessionHasNoErrors();
        SalesRevenue::sole()->delete();

        $this->store($this->payload(['invoice_no' => 'SI-500']))->assertSessionHasNoErrors();

        $this->assertSame(1, SalesRevenue::count());
        $this->assertSame(2, SalesRevenue::withTrashed()->count());
    }

    public function test_update_keeps_its_own_invoice_no_but_not_another(): void
    {
        $a = SalesRevenue::factory()->for($this->branch)->create(['invoice_no' => 'SI-A', 'created_by' => $this->user->id]);
        SalesRevenue::factory()->for($this->branch)->create(['invoice_no' => 'SI-B', 'created_by' => $this->user->id]);

        $this->actingAs($this->user)
            ->put(route('branches.sales-revenue.update', [$this->branch, $a]), $this->payload(['invoice_no' => 'SI-A']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->put(route('branches.sales-revenue.update', [$this->branch, $a]), $this->payload(['invoice_no' => 'SI-B']))
            ->assertSessionHasErrors('invoice_no');
    }
}
