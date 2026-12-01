# Inventory

Demo base for the "Add Sales Revenue" invoice scan.

- Phase 1: sign-in, forced password change, and the app layout.
- Phase 2: Sales Revenue module (VAT only).
- Phase 3: AI invoice scan for the Add Sales Revenue form (Claude API).

Stack: Laravel 12, Inertia.js (Vue 3), Tailwind CSS 4, Vite, MySQL.

## Requirements

- PHP 8.2 or newer (with `pdo_mysql`, `pdo_sqlite`, `gd`, `exif` and `fileinfo`).
  Check: `php -m | grep -iE "gd|exif|fileinfo"`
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

## AI invoice scan (Phase 3)

The user takes a photo of a sales invoice (or uploads a JPG, PNG, WebP or
PDF). The server sends it to the Claude API. The AI reads it and the Add
Sales Revenue form opens already filled in, with marks:

- **AI read** (green): the AI read the value clearly.
- **Check** (orange): the AI is not sure, a cross-check failed, or the value
  was not found. A short note shows under the field.
- **Default** (gray): a default value is used (for example discount 0).

The user checks the form and presses **Insert Data**. **The AI never saves a
record by itself.** The server still calculates the VAT and ignores values
from the browser.

### Settings (.env)

```
INVOICE_SCAN_ENABLED=true
ANTHROPIC_API_KEY=            # type it yourself; never commit it
ANTHROPIC_MODEL=claude-sonnet-5-5
INVOICE_SCAN_DISK=local       # a PRIVATE disk
```

- Get the key in the Claude Console. Set a low spending limit on it.
- If `INVOICE_SCAN_ENABLED=false` or the key is empty, the scan panel is
  hidden and the form works by hand.
- **Change the model:** set `ANTHROPIC_MODEL`. If the scan says "Scan is not
  available" and the log shows `"status":404` with the hint "Check
  ANTHROPIC_MODEL", the model name is wrong or not available to your account.
  A cheaper model to test: `claude-haiku-5-5`.
- Other values (size limit, rate limits, image size, prune days) are in
  `config/invoice_scan.php`.

How the request works: the server asks for a JSON answer with a fixed schema
(structured outputs, `output_config.format`) and low effort. It does not use
a forced `tool_choice`, because current models such as `claude-sonnet-5-5`
reject it.

### Commands

```bash
# Test the AI with a real invoice file (APP_ENV=local only).
# Prints field, value, status and note. Saves nothing.
php artisan invoice-scan:try path/to/invoice.jpg

# Delete scans that no record uses and that are older than 7 days (with files).
php artisan invoice-scan:prune
```

If `invoice-scan:try` ends with `failed` or `scan_unavailable`, it also prints
a `Reason:` line (the API error type and message, or the stop reason). Only
this local command shows it; the app and the log never do.

`invoice-scan:prune` is scheduled daily in `routes/console.php`. On the
server, run the Laravel scheduler (cron: `* * * * * php artisan schedule:run`).
On your Mac you can run `php artisan schedule:work`.

### Privacy

- **The invoice photo leaves the server.** It is sent to the Claude API
  (Anthropic) to read it. The UI says this under the upload buttons.
- Photos are stored on a private disk (`storage/app/private/invoice-scans/`),
  never in `public/`. Only signed-in users can open them through the
  `invoice-scans.image` route: the owner, or anybody when the photo belongs
  to a saved record.
- **EXIF data is removed.** Photos are rotated, made smaller (longest side
  1600 px) and saved again as JPEG. This removes EXIF data such as GPS
  location and camera details. PDF files are kept as they are.
- The file name on disk is a random ULID. The original name is kept in the
  database for display only.
- The log keeps only the scan id, HTTP status, error code and time. Never the
  key, the image or the API answer.

### Server notes

- PHP `max_execution_time` should be at least **150 seconds** on the
  production server. A normal scan takes 5 to 20 seconds, but the API
  timeout is 60 seconds and there is one retry, so the worst case is about
  121 seconds. A reverse proxy in front of PHP (nginx, Traefik) needs a read
  timeout that is just as long; many use 60 seconds by default.
- `upload_max_filesize` at least `12M` and `post_max_size` at least `16M`
  (the upload limit is 10 MB).
- `memory_limit` at least `256M` (large photos are decoded in memory).
- Phone camera upload needs HTTPS (or the same local network).

### Routes (Phase 3)

| Name | Method and URL | Use |
| --- | --- | --- |
| `branches.sales-revenue.scan` | POST `/branches/{branch}/sales-revenue/scan` | Scan one file (multipart field `invoice`), JSON answer |
| `invoice-scans.image` | GET `/invoice-scans/{invoiceScan}/image` | Show a saved photo |
| `invoice-scans.destroy` | DELETE `/invoice-scans/{invoiceScan}` | Delete your own unlinked scan ("Retake") |

Scan errors use `{code, message}`: `invalid_file` (422), `not_invoice` (422),
`busy` (429), `rate_limited` (429), `scan_unavailable` (503), `timeout` (504),
`failed` (502). Rate limit: 10 scans per minute and 200 per day per user.

### Tests

All scan tests use a fake Claude API (`Http::fake()` and
`Http::preventStrayRequests()`). They never call the real API.
