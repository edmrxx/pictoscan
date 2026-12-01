<?php

namespace Tests\Feature\SalesRevenue;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\SalesRevenue;
use Inertia\Testing\AssertableInertia as Assert;

class SalesRevenueListTest extends SalesRevenueTestCase
{
    private function make(array $attributes): SalesRevenue
    {
        return SalesRevenue::factory()
            ->for($this->branch)
            ->for($attributes['customer'] ?? $this->customer)
            ->create([...collect($attributes)->except('customer')->all(), 'created_by' => $this->user->id]);
    }

    private function list(array $query = [])
    {
        return $this->actingAs($this->user)->get(route('branches.sales-revenue.index', [$this->branch, ...$query]));
    }

    public function test_list_shows_rows_of_this_branch_only(): void
    {
        $this->make(['invoice_no' => 'MINE-1']);
        SalesRevenue::factory()->for(Branch::factory())->create(['invoice_no' => 'OTHER-1', 'created_by' => $this->user->id]);

        $this->list()->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('SalesRevenue/Index')
            ->has('records.data', 1)
            ->where('records.data.0.invoice_no', 'MINE-1')
            ->where('records.data.0.customer', $this->customer->name)
            ->where('filters.sort', 'date')
            ->where('filters.direction', 'desc'));
    }

    public function test_search_by_invoice_description_and_customer(): void
    {
        $acme = Customer::factory()->create(['name' => 'Acme Foods']);
        $this->make(['invoice_no' => 'SI-111', 'description' => 'Lunch']);
        $this->make(['invoice_no' => 'SI-222', 'description' => 'Party package']);
        $this->make(['invoice_no' => 'SI-333', 'description' => 'Dinner', 'customer' => $acme]);

        $this->list(['search' => '111'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'SI-111'));

        $this->list(['search' => 'party'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'SI-222'));

        $this->list(['search' => 'Acme'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'SI-333')
            ->where('filters.search', 'Acme'));
    }

    public function test_search_never_returns_rows_of_another_branch(): void
    {
        $this->make(['invoice_no' => 'SI-1', 'description' => 'Shared word', 'order_status' => 'Pending']);
        SalesRevenue::factory()->for(Branch::factory())->create([
            'invoice_no' => 'SI-2', 'description' => 'Shared word', 'order_status' => 'Completed', 'created_by' => $this->user->id,
        ]);

        $this->list(['search' => 'Shared', 'status' => 'Pending'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'SI-1'));
    }

    public function test_sort_by_column(): void
    {
        $this->make(['invoice_no' => 'B', 'gross_amount' => '200.00', 'entry_date' => '2026-11-02']);
        $this->make(['invoice_no' => 'A', 'gross_amount' => '300.00', 'entry_date' => '2026-11-03']);
        $this->make(['invoice_no' => 'C', 'gross_amount' => '100.00', 'entry_date' => '2026-11-01']);

        $this->list()->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.invoice_no', 'A')->where('records.data.2.invoice_no', 'C'));

        $this->list(['sort' => 'invoice_no', 'direction' => 'asc'])->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.invoice_no', 'A')->where('records.data.1.invoice_no', 'B'));

        $this->list(['sort' => 'amount', 'direction' => 'desc'])->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.invoice_no', 'A')->where('records.data.2.invoice_no', 'C'));
    }

    public function test_sort_by_customer_name(): void
    {
        $zed = Customer::factory()->create(['name' => 'Zed Store']);
        $abe = Customer::factory()->create(['name' => 'Abe Store']);
        $this->make(['invoice_no' => 'Z', 'customer' => $zed]);
        $this->make(['invoice_no' => 'A', 'customer' => $abe]);

        $this->list(['sort' => 'customer', 'direction' => 'asc'])->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.customer', 'Abe Store')->where('records.data.1.customer', 'Zed Store'));
    }

    public function test_unknown_sort_and_filters_are_ignored(): void
    {
        $this->make(['invoice_no' => 'SI-1']);

        $this->list(['sort' => 'password', 'direction' => 'sideways', 'status' => 'Nope', 'date_from' => 'yesterday'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('records.data', 1)
                ->where('filters.sort', 'date')
                ->where('filters.direction', 'desc')
                ->where('filters.status', '')
                ->where('filters.date_from', ''));
    }

    public function test_filter_by_date_range_and_status(): void
    {
        $this->make(['invoice_no' => 'OLD', 'entry_date' => '2026-10-01', 'order_status' => 'Completed']);
        $this->make(['invoice_no' => 'MID', 'entry_date' => '2026-11-15', 'order_status' => 'Pending']);
        $this->make(['invoice_no' => 'NEW', 'entry_date' => '2026-11-30', 'order_status' => 'Completed']);

        $this->list(['date_from' => '2026-11-01', 'date_to' => '2026-11-30'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 2));

        $this->list(['date_from' => '2026-11-01', 'status' => 'Completed'])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'NEW'));
    }

    public function test_pagination_has_25_rows_per_page(): void
    {
        SalesRevenue::factory()->count(30)->for($this->branch)->for($this->customer)->create(['created_by' => $this->user->id]);

        $this->list()->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 25)
            ->where('records.total', 30)
            ->where('records.per_page', 25));

        $this->list(['page' => 2, 'search' => ''])->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 5)
            ->where('records.current_page', 2));
    }

    public function test_deleted_rows_are_not_listed(): void
    {
        $this->make(['invoice_no' => 'KEEP']);
        $this->make(['invoice_no' => 'GONE'])->delete();

        $this->list()->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.invoice_no', 'KEEP'));
    }
}
