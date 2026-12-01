# Inventory

Demo base for the "Add Sales Revenue" invoice scan.

- Phase 1: sign-in, forced password change, and the app layout.
- Phase 2: Sales Revenue module (VAT only).

Stack: Laravel 12, Inertia.js (Vue 3), Tailwind CSS 4, Vite, MySQL.

## Requirements

- PHP 8.2 or newer (with `pdo_mysql` and `pdo_sqlite`)
- Composer 2
- Node.js 20 or newer, and npm
- MySQL 8 (or MariaDB 10.6+)

## Setup

1. Install the packages:

   ```bash
   composer install
   npm install
   ```

2. Make your `.env` file and the app key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Create the database `db_scan` (empty):

   ```sql
   CREATE DATABASE db_scan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Open `.env` and set the database values:
   `DB_HOST`, `DB_PORT`, `DB_DATABASE=db_scan`, `DB_USERNAME`, `DB_PASSWORD`.

5. Set the first admin password. Open `.env` and type a strong password
   after `SEED_ADMIN_PASSWORD=` yourself. Do not commit `.env`.
   The username comes from `SEED_ADMIN_USERNAME` (default: `admin`).
   On a server (for example Coolify), set these values in the server
   environment, not in a file.

6. Create the tables and the admin user:

   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   The seeder creates the admin user only once. It never changes the
   password of a user that already exists. If `SEED_ADMIN_PASSWORD` is
   empty, the seeder stops with an error.

## Demo data (optional)

Sample data for the client demo (1 business account, 1 branch, 3 customers
with "Various Customers", 8 sales revenue rows). Run it by hand, after
`php artisan db:seed`:

```bash
php artisan db:seed --class=DemoDataSeeder
```

It is safe to run again. It does not make duplicate rows.

## Run

Use two terminals:

```bash
php artisan serve
npm run dev
```

Open http://127.0.0.1:8000/login and sign in as the admin user.
On the first sign-in, the app asks you to change the password.

For a production build of the front end: `npm run build`.

## Tests

The tests use SQLite in memory. They never touch `db_scan`.

```bash
php artisan test
```

JavaScript VAT test (same values as the PHP test):

```bash
npm run test:js
```

Code style:

```bash
vendor/bin/pint
```

## Notes

- `APP_NAME` sets the system name everywhere (sidebar, login, page titles).
- Set `SESSION_SECURE_COOKIE=true` when the site runs on HTTPS.
- The sidebar menu is in `resources/js/config/menu.js`.
- Design tokens (colors, radius, shadows) are in `resources/css/app.css`.
- Alerts and toasts: use the helpers in `resources/js/lib/alert.js`.

## Routes (Phase 2)

All routes need sign-in and a changed password.

| Name | Method and URL | Page |
| --- | --- | --- |
| `business-accounts.index` | GET `/business-accounts` | Business Accounts (read-only) |
| `business-accounts.branches.index` | GET `/business-accounts/{businessAccount}/branches` | Branches (read-only) |
| `branches.sales-revenue.index` | GET `/branches/{branch}/sales-revenue` | Sales Revenue list |
| `branches.sales-revenue.create` | GET `/branches/{branch}/sales-revenue/create` | Add form |
| `branches.sales-revenue.store` | POST `/branches/{branch}/sales-revenue` | Save new |
| `branches.sales-revenue.show` | GET `/branches/{branch}/sales-revenue/{sales_revenue}` | View |
| `branches.sales-revenue.edit` | GET `/branches/{branch}/sales-revenue/{sales_revenue}/edit` | Edit form |
| `branches.sales-revenue.update` | PUT `/branches/{branch}/sales-revenue/{sales_revenue}` | Save changes |
| `branches.sales-revenue.destroy` | DELETE `/branches/{branch}/sales-revenue/{sales_revenue}` | Soft delete |
| `customers.store` | POST `/customers` (JSON) | "Add Customer" modal |

A sales revenue record must belong to the branch in the URL. If not, the
result is 404.

The list accepts these query values: `search`, `sort`, `direction`,
`date_from`, `date_to`, `status`, `page` (25 rows per page).

## VAT rule

The amount after discount is VAT-inclusive (it is what the customer paid).

```
Amount after discount = Gross Amount - Discount
Total Vat             = round(Amount after discount x 12 / 112, 2)   (half up)
Net Of Vat            = Amount after discount - Total Vat
```

- `App\Services\VatCalculator` does the math in integer cents (no float math).
  Net Of Vat + Total Vat is always equal to the amount after discount.
- `resources/js/lib/vat.js` has the same formula for the live preview.
- The server is the source of truth. On save, the server calculates the
  values again and ignores any computed value from the browser.
- Limits: 0 to 999,999,999.99, up to 2 decimals. Commas are accepted
  ("1,234.50"). The discount cannot be more than the gross amount.

## Option lists

Order statuses, payment methods and VAT rates are in
`config/sales_revenue.php` (demo values). Change them there. The form, the
filters and the validation use the same lists.
