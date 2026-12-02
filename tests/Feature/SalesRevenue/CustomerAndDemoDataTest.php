<?php

namespace Tests\Feature\SalesRevenue;

use App\Models\Branch;
use App\Models\BusinessAccount;
use App\Models\Customer;
use App\Models\SalesRevenue;
use App\Models\User;
use App\Services\VatCalculator;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;

class CustomerAndDemoDataTest extends SalesRevenueTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The demo seeder copies logo files. Keep them out of the real storage.
        Storage::fake(BusinessAccount::LOGO_DISK);
    }

    public function test_add_customer_returns_the_new_customer(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('customers.store'), [
            'name' => '  New Buyer Inc.  ',
            'tin' => '111-222-333-00000',
            'address' => 'Ormoc City',
        ]);

        $response->assertCreated();
        $customer = Customer::where('name', 'New Buyer Inc.')->sole();
        $response->assertExactJson(['customer' => [
            'id' => $customer->id,
            'name' => 'New Buyer Inc.',
            'tin' => '111-222-333-00000',
            'address' => 'Ormoc City',
        ]]);
        $this->assertFalse($customer->is_system);
    }

    public function test_add_customer_rejects_duplicate_name_in_any_case(): void
    {
        Customer::factory()->create(['name' => 'Juan Store']);

        $this->actingAs($this->user)
            ->postJson(route('customers.store'), ['name' => 'JUAN store'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'A customer with this name already exists.']);

        $this->actingAs($this->user)
            ->postJson(route('customers.store'), ['name' => '', 'tin' => str_repeat('1', 21)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'tin']);
    }

    public function test_add_customer_cannot_make_a_system_customer(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('customers.store'), ['name' => 'Sneaky', 'is_system' => true])
            ->assertCreated();

        $this->assertFalse(Customer::where('name', 'Sneaky')->sole()->is_system);
    }

    public function test_system_customer_cannot_be_renamed_or_deleted(): void
    {
        $system = Customer::factory()->system()->create(['name' => 'Various Customers']);

        try {
            $system->update(['name' => 'Other']);
            $this->fail('Rename was allowed.');
        } catch (LogicException) {
        }

        try {
            $system->delete();
            $this->fail('Delete was allowed.');
        } catch (LogicException) {
        }

        $this->assertDatabaseHas('customers', ['id' => $system->id, 'name' => 'Various Customers']);
    }

    public function test_demo_seeder_creates_data_and_is_safe_to_run_again(): void
    {
        User::factory()->create(['username' => config('seeding.admin_username')]);

        $this->seed(DemoDataSeeder::class);

        $counts = fn () => [BusinessAccount::count(), Branch::count(), Customer::count(), SalesRevenue::withTrashed()->count()];
        $first = $counts();

        $this->assertSame(8, SalesRevenue::count());
        $this->assertSame(1, Customer::where('is_system', true)->count());

        // Four demo accounts, each with a logo file.
        $demo = BusinessAccount::whereIn('business_name', ["Dunkin' Donuts", 'Jollibee Foods, Corporation', 'KFC', "McDonald's"])->get();
        $this->assertCount(4, $demo);
        $demo->each(function (BusinessAccount $a) {
            $this->assertNotNull($a->logo_path);
            Storage::disk(BusinessAccount::LOGO_DISK)->assertExists($a->logo_path);
        });

        // Dummy branches: McDonald's 5, Dunkin' Donuts 3, KFC 2, Jollibee 1.
        $branchCounts = BusinessAccount::withCount('branches')
            ->whereIn('business_name', ["McDonald's", "Dunkin' Donuts", 'KFC', 'Jollibee Foods, Corporation'])
            ->pluck('branches_count', 'business_name')
            ->all();
        $this->assertEquals(["McDonald's" => 5, "Dunkin' Donuts" => 3, 'KFC' => 2, 'Jollibee Foods, Corporation' => 1], $branchCounts);

        // Soft delete one row, then run again: still no new rows.
        SalesRevenue::first()->delete();
        $this->seed(DemoDataSeeder::class);

        $this->assertSame($first, $counts());

        // Every demo row has correct VAT.
        SalesRevenue::withTrashed()->get()->each(function (SalesRevenue $r) {
            $this->assertSame(
                VatCalculator::toCents($r->net_of_vat) + VatCalculator::toCents($r->total_vat),
                VatCalculator::toCents($r->amount_after_discount),
            );
        });
    }

    public function test_default_customer_various_customers_fills_tin_and_address(): void
    {
        User::factory()->create(['username' => config('seeding.admin_username')]);
        $this->seed(DemoDataSeeder::class);

        $various = Customer::where('name', 'Various Customers')->sole();
        $this->assertTrue($various->is_system);
        $branch = Branch::where('address', 'like', 'Cor. Lopez Jaena%')->sole();

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.create', $branch))
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaults.customer_id', $various->id)
                ->where('customers.0', [
                    'id' => $various->id,
                    'name' => 'Various Customers',
                    'tin' => '000-000-000-00000',
                    'address' => 'Ormoc City, Leyte',
                ]));
    }

    public function test_create_page_works_without_a_system_customer(): void
    {
        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.create', $this->branch))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('defaults.customer_id', null));
    }
}
