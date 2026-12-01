<?php

namespace Tests\Feature\SalesRevenue;

use App\Models\Branch;
use App\Models\BusinessAccount;
use App\Models\SalesRevenue;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class SalesRevenueCrudTest extends SalesRevenueTestCase
{
    public function test_guest_cannot_open_any_page_of_this_module(): void
    {
        $record = SalesRevenue::factory()->for($this->branch)->create(['created_by' => $this->user->id]);
        $account = $this->branch->businessAccount;

        $gets = [
            route('business-accounts.index'),
            route('business-accounts.branches.index', $account),
            route('branches.sales-revenue.index', $this->branch),
            route('branches.sales-revenue.create', $this->branch),
            route('branches.sales-revenue.show', [$this->branch, $record]),
            route('branches.sales-revenue.edit', [$this->branch, $record]),
        ];

        foreach ($gets as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post(route('branches.sales-revenue.store', $this->branch), $this->payload())->assertRedirect(route('login'));
        $this->put(route('branches.sales-revenue.update', [$this->branch, $record]), $this->payload())->assertRedirect(route('login'));
        $this->delete(route('branches.sales-revenue.destroy', [$this->branch, $record]))->assertRedirect(route('login'));
        $this->postJson(route('customers.store'), ['name' => 'New'])->assertUnauthorized();

        $this->assertSame(1, SalesRevenue::count());
    }

    public function test_business_accounts_and_branches_lists(): void
    {
        $account = $this->branch->businessAccount;

        $this->actingAs($this->user)
            ->get(route('business-accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BusinessAccounts/Index')
                ->where('accounts.data.0.business_name', $account->business_name)
                ->where('accounts.data.0.branches_count', 1));

        $this->actingAs($this->user)
            ->get(route('business-accounts.branches.index', $account))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Branches/Index')
                ->where('account.business_name', $account->business_name)
                ->where('branches.data.0.address', $this->branch->address));
    }

    public function test_create_page_has_defaults_and_options(): void
    {
        $this->travelTo(now()->setTimezone('Asia/Manila')->setDate(2026, 12, 2)->setTime(1, 0));

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.create', $this->branch))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SalesRevenue/Form')
                ->where('record', null)
                ->where('defaults.entry_date', '2026-12-02')
                ->where('defaults.order_status', 'Completed')
                ->where('defaults.payment_method', 'Cash')
                ->where('defaults.vat_rate', 12)
                ->where('options.vat_rates.0', ['value' => 12, 'label' => '12%', 'type' => 'Vatable Sales'])
                ->where('branch.business_account.client_name', $this->branch->businessAccount->client_name));
    }

    public function test_create_works_and_the_server_recalculates(): void
    {
        $response = $this->actingAs($this->user)->post(
            route('branches.sales-revenue.store', $this->branch),
            $this->payload([
                // Wrong computed values from the browser. They must be ignored.
                'amount_after_discount' => '1.00',
                'total_vat' => '999.99',
                'net_of_vat' => '5.00',
                'vat_type' => 'Hacked',
                'created_by' => 999,
                'branch_id' => 999,
            ]),
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('branches.sales-revenue.index', $this->branch));
        $response->assertSessionHas('success', 'Sales revenue added');

        $record = SalesRevenue::sole();
        $this->assertSame('2240.00', $record->gross_amount);
        $this->assertSame('240.00', $record->discount);
        $this->assertSame('2000.00', $record->amount_after_discount);
        $this->assertSame('214.29', $record->total_vat);
        $this->assertSame('1785.71', $record->net_of_vat);
        $this->assertSame('Vatable Sales', $record->vat_type);
        $this->assertSame('12.00', $record->vat_rate);
        $this->assertSame($this->branch->id, $record->branch_id);
        $this->assertSame($this->user->id, $record->created_by);
    }

    public function test_amounts_with_commas_are_accepted(): void
    {
        $this->actingAs($this->user)->post(
            route('branches.sales-revenue.store', $this->branch),
            $this->payload(['gross_amount' => '1,234,567.5', 'discount' => '1,000']),
        )->assertSessionHasNoErrors();

        $record = SalesRevenue::sole();
        $this->assertSame('1234567.50', $record->gross_amount);
        $this->assertSame('1000.00', $record->discount);
        $this->assertSame('1233567.50', $record->amount_after_discount);
        $this->assertSame('132167.95', $record->total_vat);
        $this->assertSame('1101399.55', $record->net_of_vat);
    }

    public function test_empty_discount_is_zero(): void
    {
        $this->actingAs($this->user)->post(
            route('branches.sales-revenue.store', $this->branch),
            $this->payload(['gross_amount' => '1120', 'discount' => '']),
        )->assertSessionHasNoErrors();

        $this->assertSame('120.00', SalesRevenue::sole()->total_vat);
    }

    public function test_show_page(): void
    {
        $record = SalesRevenue::factory()->for($this->branch)->for($this->customer)->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.show', [$this->branch, $record]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SalesRevenue/Show')
                ->where('record.invoice_no', $record->invoice_no)
                ->where('record.customer.tin', $this->customer->tin)
                ->where('record.created_by', $this->user->name));
    }

    public function test_edit_and_update_recalculate_the_vat(): void
    {
        $record = SalesRevenue::factory()->for($this->branch)->for($this->customer)->create([
            'gross_amount' => '100.00',
            'discount' => '0.00',
            'created_by' => $this->user->id,
        ]);
        $this->assertSame('10.71', $record->total_vat);

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.edit', [$this->branch, $record]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SalesRevenue/Form')
                ->where('record.id', $record->id)
                ->where('defaults.vat_rate', 12)
                ->where('defaults.customer_id', $this->customer->id)
                ->where('defaults.gross_amount', '100.00'));

        $response = $this->actingAs($this->user)->put(
            route('branches.sales-revenue.update', [$this->branch, $record]),
            $this->payload(['invoice_no' => $record->invoice_no, 'gross_amount' => '1120.00', 'discount' => '0', 'total_vat' => '1.00']),
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('branches.sales-revenue.index', $this->branch));
        $response->assertSessionHas('success', 'Sales revenue updated');

        $record->refresh();
        $this->assertSame('1120.00', $record->amount_after_discount);
        $this->assertSame('120.00', $record->total_vat);
        $this->assertSame('1000.00', $record->net_of_vat);
        $this->assertSame($this->user->id, $record->updated_by);
    }

    public function test_delete_is_a_soft_delete(): void
    {
        $record = SalesRevenue::factory()->for($this->branch)->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user)
            ->from(route('branches.sales-revenue.index', $this->branch))
            ->delete(route('branches.sales-revenue.destroy', [$this->branch, $record]))
            ->assertRedirect(route('branches.sales-revenue.index', $this->branch))
            ->assertSessionHas('success', 'Sales revenue deleted');

        $this->assertSoftDeleted($record);
        $this->assertSame(0, SalesRevenue::count());
        $this->assertSame(1, SalesRevenue::withTrashed()->count());

        // A deleted record cannot be opened.
        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.show', [$this->branch, $record]))
            ->assertNotFound();
    }

    public function test_record_of_another_branch_returns_404(): void
    {
        $other = Branch::factory()->for(BusinessAccount::factory())->create();
        $record = SalesRevenue::factory()->for($other)->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user);

        $this->get(route('branches.sales-revenue.show', [$this->branch, $record]))->assertNotFound();
        $this->get(route('branches.sales-revenue.edit', [$this->branch, $record]))->assertNotFound();
        $this->put(route('branches.sales-revenue.update', [$this->branch, $record]), $this->payload())->assertNotFound();
        $this->delete(route('branches.sales-revenue.destroy', [$this->branch, $record]))->assertNotFound();

        $this->assertNotSoftDeleted($record);
    }

    public function test_forced_password_change_also_protects_this_module(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->get(route('branches.sales-revenue.index', $this->branch))
            ->assertRedirect(route('password.change'));
    }
}
