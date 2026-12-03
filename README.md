# Inventory

Demo base for the "Add Sales Revenue" invoice scan.

- Phase 1: sign-in, forced password change, and the app layout.
- Phase 2: Sales Revenue module (VAT only).
- Phase 3: AI invoice scan for the Add Sales Revenue form (Claude API).
- Phase 4: Docker image and settings to deploy on Coolify.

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
server, run the Laravel scheduler (cron: `* * * * * php artisan schedule:run`;
on Coolify, see "Deploy on Coolify").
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

A normal scan takes 5 to 20 seconds. The worst case is longer: the API
timeout is 60 seconds and there is one retry (2 tries + 1 second wait), plus
about 15 seconds to prepare the image. That is about **136 seconds**.

The Docker image (see "Deploy on Coolify") already sets these limits:

| Limit | Value |
| --- | --- |
| PHP `max_execution_time` (php-fpm) | 170 s |
| php-fpm `request_terminate_timeout` | 170 s |
| nginx `fastcgi_read_timeout` | 180 s |
| PHP `upload_max_filesize` / `post_max_size` | 12M (the upload limit is 10 MB) |
| nginx `client_max_body_size` | 12M |
| PHP `memory_limit` | 256M (large photos are decoded in memory) |

On another server, use at least the same values. A reverse proxy in front
of PHP needs a read timeout that is just as long. Phone camera upload needs
HTTPS (or the same local network).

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

## Business account logos

The logos are static files in `public/images/logos/` (in git). The column
`business_accounts.logo_path` keeps only the file name, for example
`kfc.png`. `DemoDataSeeder` links the demo logos.

To change a logo: replace the file in `public/images/logos/` (same name),
then commit, push and deploy. The logo URL has a `?v=` value made from the
file content, so browsers load the new logo at once. If a file is missing,
the card shows the first letter of the business name.

Note: these files are public (anybody with the link can open them). Do not
put private images in this folder.

## Deploy on Coolify (Phase 4)

The repo has a `Dockerfile`. Coolify builds the image on the server. One
container runs nginx and php-fpm. MySQL is a separate Coolify resource.
There is no queue worker. The scan runs while the user waits.

### Coolify settings

| Setting | Value |
| --- | --- |
| Build pack | Dockerfile |
| Base directory | `/` |
| Dockerfile location | `/Dockerfile` |
| Ports Exposes | `8080` |
| Health check path | `/up` (port 8080, no sign-in, no database) |
| Volume mount (container path) | `/var/www/html/storage/app` |
| Scheduled task | `php artisan schedule:run`, frequency `* * * * *` (every minute) |

- **Volume:** use a Coolify *Volume Mount* (a Docker volume), not a
  *Directory Mount*. The invoice photos are in
  `storage/app/private/invoice-scans/`. Without
  the volume, the photos are lost on each new deploy.
- The app runs as the user `www-data` (uid 33). A new Docker volume gets
  this owner. A directory mount from the server does not, and the container
  then stops with a clear "not writable" message in the logs.
- Do not open port 8080 to the internet. Only Coolify's proxy (Traefik) may
  reach it. The app trusts the proxy headers (HTTPS, client IP).
- Do not set the base image `AUTORUN_*` values. The app has its own start-up
  script (`docker/entrypoint.d/60-pictoscan.sh`).

### Environment variables

Type these in the Coolify "Environment Variables" screen. The full list
(names only) is at the bottom of `.env.example`. **Never put a real value
in git or in a chat.**

| Name | Value / meaning |
| --- | --- |
| `APP_NAME` | `Inventory` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | **Secret.** Make it on your Mac with `php artisan key:generate --show`, then type it in Coolify. Do not change it later (sessions and encrypted values use it). |
| `APP_URL` | The HTTPS link, for example `https://scan.example.com` |
| `APP_TIMEZONE` | `Asia/Manila` |
| `LOG_CHANNEL` | `stderr` (Coolify shows the logs) |
| `LOG_LEVEL` | `info` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` | From the Coolify MySQL resource (internal host name) |
| `DB_PASSWORD` | **Secret.** From the Coolify MySQL resource |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` |
| `FILESYSTEM_DISK` | `local` |
| `SEED_ADMIN_USERNAME` | `admin` |
| `SEED_ADMIN_PASSWORD` | **Secret.** At least 12 characters, not a common password. Used only by `db:seed`. |
| `INVOICE_SCAN_ENABLED` | `true` |
| `ANTHROPIC_API_KEY` | **Secret.** From the Claude Console. Set a low spending limit. |
| `ANTHROPIC_MODEL` | `claude-sonnet-5-5` |
| `INVOICE_SCAN_DISK` | `local` (private disk) |
| `AUTO_MIGRATE` | `false` (or `true` to run `migrate --force` on each start) |
| `VITE_APP_NAME` | `Inventory`. Mark it as a **build variable**. It is used by `npm run build`. |

### First deploy

1. Create the MySQL resource in Coolify. Copy its values to the `DB_*`
   variables.
2. Create the app from the GitHub repo with the settings above. Add the
   volume and the environment variables. Deploy.
3. Open the Coolify terminal of the app container and run:

   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan db:seed --class=DemoDataSeeder --force   # demo data only
   ```

4. Open the HTTPS link. Sign in as `admin` with `SEED_ADMIN_PASSWORD`.
   The app asks you to change the password. Change it.
5. Add the scheduled task (`php artisan schedule:run`, every minute).

In production, `db:seed` stops if `SEED_ADMIN_PASSWORD` is empty, shorter
than 12 characters, or a well-known weak password. It never changes the
password of an admin user that already exists.

### Later deploys

Push to GitHub and deploy again. The container makes the Laravel caches
(config, route, view, event) at each start. When the update has a new
migration, run `php artisan migrate --force` in the Coolify terminal, or set
`AUTO_MIGRATE=true`. The container never runs `db:seed` by itself.

### Privacy, backup and camera

- **Privacy:** each invoice photo is sent to Anthropic's AI service (the
  Claude API) to read it. Get the client's OK before real invoices are used.
- **Backup:** use Coolify's scheduled backup for the MySQL resource. The photo
  volume is **not** backed up by default.
- **Phone camera:** the "Take photo" button works on the HTTPS link.
- Search engines: `robots.txt` blocks all robots, and every response has
  `X-Robots-Tag: noindex, nofollow` in production.

### Troubleshooting

| Problem | Check |
| --- | --- |
| 502 / "Bad Gateway" / "no available server" | "Ports Exposes" must be `8080`. Wait until the container is healthy. Read the container logs (start-up script errors show there). |
| The container stops with "not writable" | The volume is a directory mount, or has the wrong owner. Use a Coolify volume on `/var/www/html/storage/app`. |
| Scan timeout | The limits are in "Server notes" above (170 s PHP, 180 s nginx). A proxy or CDN in front of Coolify (for example Cloudflare) can have a shorter timeout. |
| Invoice photos are lost after a deploy | The volume is not mounted on `/var/www/html/storage/app`. |
| The scan says "Scan is not available" and the log shows `"status":404` | The model name is wrong. Change `ANTHROPIC_MODEL` (for example `claude-haiku-5-5`) and restart. |
| "419 Page Expired" or you cannot sign in | `APP_URL` must be the HTTPS link and `SESSION_SECURE_COOKIE=true`. Run `migrate --force` (the sessions table). |
| The page title shows "App" | Set `VITE_APP_NAME` as a build variable and deploy again. |
| A changed env value has no effect | Restart or redeploy. The config cache is made at container start. |

### Check the image on your Mac (optional)

```bash
docker build -t pictoscan .
```

