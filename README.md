# Inventory

Demo base for the "Add Sales Revenue" invoice scan.
Phase 1: sign-in, forced password change, and the app layout.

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
