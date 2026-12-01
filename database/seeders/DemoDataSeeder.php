<?php

namespace Database\Seeders;

use App\Models\BusinessAccount;
use App\Models\Customer;
use App\Models\SalesRevenue;
use App\Models\User;
use App\Services\VatCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Sample data for the client demo. Replace with real data later.
 *
 * Run by hand:  php artisan db:seed --class=DemoDataSeeder
 * It is NOT part of DatabaseSeeder. It is safe to run again: every row is
 * found by a natural key first, so no duplicate rows are made.
 */
class DemoDataSeeder extends Seeder
{
    public function run(VatCalculator $vat): void
    {
        $admin = User::where('username', config('seeding.admin_username'))->first();

        if (! $admin) {
            throw new RuntimeException('The admin user does not exist. Run "php artisan db:seed" first.');
        }

        $account = BusinessAccount::firstOrCreate(
            ['client_name' => 'Jollibee Foods Corporation'],
            ['business_name' => 'Jollibee Foods, Corporation', 'is_active' => true],
        );

        $branch = $account->branches()->firstOrCreate(
            ['address' => 'Cor. Lopez Jaena Street and J. Navarro Street, Ormoc City'],
            ['is_active' => true],
        );

        $various = $this->customer('Various Customers', '000-000-000-00000', 'Ormoc City, Leyte', system: true);
        $maria = $this->customer('Maria Santos Dela Cruz', '123-456-789-00000', 'Brgy. Cogon, Ormoc City');
        $juan = $this->customer('Juan Reyes Trading', '987-654-321-00000', 'Real Street, Ormoc City');

        $today = Carbon::now(config('app.timezone'))->startOfDay();

        // [days ago, invoice no., customer, description, status, payment, gross, discount]
        $rows = [
            [1, 'SI-000101', $various, 'Dine-in meals', 'Completed', 'Cash', '2240.00', '240.00'],
            [3, 'SI-000102', $various, 'Take-out order', 'Completed', 'GCash', '1120.00', '0.00'],
            [5, 'SI-000103', $maria, 'Party package for 20 persons', 'Completed', 'Bank Transfer', '15680.00', '500.00'],
            [8, 'SI-000104', $various, 'Drive-thru order', 'Completed', 'Card', '333.33', '0.00'],
            [12, 'SI-000105', $juan, 'Bulk order for office event', 'Pending', 'Bank Transfer', '8960.00', '0.00'],
            [16, 'SI-000106', $various, 'Delivery order', 'Completed', 'GCash', '785.50', '35.50'],
            [21, 'SI-000107', $maria, 'Birthday party add-ons', 'Cancelled', 'Cash', '4480.00', '0.00'],
            [27, 'SI-000108', $various, 'Breakfast meals', 'Completed', 'Cash', '100.00', '0.00'],
        ];

        foreach ($rows as [$daysAgo, $invoice, $customer, $description, $status, $payment, $gross, $discount]) {
            $exists = SalesRevenue::withTrashed()
                ->where('branch_id', $branch->id)
                ->where('invoice_no', $invoice)
                ->exists();

            if ($exists) {
                continue;
            }

            $record = new SalesRevenue([
                'customer_id' => $customer->id,
                'entry_date' => $today->copy()->subDays($daysAgo)->toDateString(),
                'order_status' => $status,
                'payment_method' => $payment,
                'description' => $description,
                'invoice_no' => $invoice,
                'gross_amount' => $gross,
                'discount' => $discount,
                'vat_rate' => 12,
            ]);
            $record->forceFill([
                ...$vat->calculate($gross, $discount, 12),
                'vat_type' => config('sales_revenue.vat_rates')[12],
                'branch_id' => $branch->id,
                'created_by' => $admin->id,
            ]);
            $record->save();
        }

        $this->command?->info('Demo data is ready.');
    }

    private function customer(string $name, string $tin, string $address, bool $system = false): Customer
    {
        $customer = Customer::firstOrNew(['name' => $name]);

        if (! $customer->exists) {
            $customer->fill(['tin' => $tin, 'address' => $address]);
            $customer->is_system = $system;
            $customer->save();
        }

        return $customer;
    }
}
