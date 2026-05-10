# AutoReport — Laravel VIN Scanner & Report App

A complete Laravel 13 app that lets a logged-in user scan or type a VIN, generates a professional vehicle history report from NHTSA's free APIs, and stores every report in their personal history.

## Features

- **Authentication** — register, login (with rate-limiting: 5 attempts / 60s), logout, session regeneration
- **VIN entry** — type the 17-char VIN or tap the camera icon to scan it from the windshield/door-jamb using your device camera + Tesseract.js OCR (lazy-loaded)
- **Report generation** — pulls full vehicle specs from NHTSA vPIC (~130 fields) and open safety recalls from the NHTSA Recalls API
- **History** — every report (success or failure) is saved to a per-user `vin_reports` table with full JSON payload for re-rendering
- **Pluggable paid provider** — switch in VinAudit / ClearVin / Carfax / AutoCheck by setting two env vars and filling in one method
- **Print to PDF** — every report has a print stylesheet ready

## Stack

- Laravel 13 (PHP 8.4 per composer.json)
- SQLite (default — switch to MySQL by editing `.env`)
- Bootstrap 5.3 + Bootstrap Icons + jQuery 3.7 (all CDN-loaded — no `npm run build` needed)
- Tesseract.js (CDN-loaded on demand) for in-browser VIN OCR

## Setup

```bash
# 1. Install PHP deps (you need PHP 8.4 + composer)
composer install

# 2. Environment file (already shipped as .env, but you can regenerate)
cp .env.example .env
php artisan key:generate

# 3. Create the SQLite database
touch database/database.sqlite

# 4. Run migrations
php artisan migrate

# 5. Start the dev server
php artisan serve
```

Open `http://localhost:8000`, click **Create one** to register, then scan a VIN.

### Test VIN

Try `1FA6P8TD5M5100001` — a real 2021 Ford Mustang.

## Database schema

Three migrations run in order:

1. `create_users_table` — Laravel's default users + password resets + sessions tables (already shipped)
2. `create_cache_table`, `create_jobs_table` — Laravel defaults
3. **`create_vin_reports_table`** — *the new one I added*. Stores:
   - `user_id` (FK with cascade delete), `vin`
   - Summary cols: `make`, `model`, `model_year`, `vehicle_type`, `body_class`, `manufacturer`, `plant_country`, `engine`, `fuel_type`, `transmission`
   - `recalls_count`, `provider`
   - Full JSON: `decoded_data`, `recalls_data`, `extra_data`
   - Audit: `is_valid_vin`, `error_message`
   - Indexes on `(user_id, created_at)` and `(user_id, vin)` for fast history queries

## Adding a paid Carfax-style provider

Carfax has **no public API**. To use a real Carfax/AutoCheck/VinAudit/ClearVin feed you need a paid agreement and key, then in `.env`:

```
PAID_VIN_PROVIDER=vinaudit          # or clearvin / carfax / autocheck
PAID_VIN_API_KEY=your-key-here
```

Open `app/Services/Vin/VinReportService.php` → `fetchPaidProviderData()` and fill in the URL/headers for your provider. The report view will automatically render the returned JSON under "Additional Report Data."

## Where the code lives

| Path | What it does |
|---|---|
| `app/Models/VinReport.php` | Eloquent model |
| `app/Services/Vin/VinValidator.php` | ISO 3779 VIN check-digit validator |
| `app/Services/Vin/VinReportService.php` | NHTSA + paid-provider orchestration |
| `app/Http/Controllers/Auth/*` | Login & Register controllers |
| `app/Http/Controllers/DashboardController.php` | Dashboard with stats |
| `app/Http/Controllers/VinReportController.php` | List / generate / view / delete |
| `routes/web.php` | All routes (guest + auth groups) |
| `bootstrap/app.php` | Guest→login redirect |
| `config/services.php` | NHTSA + paid-provider config keys |
| `resources/views/layouts/app.blade.php` | Master layout (Bootstrap + jQuery) |
| `resources/views/auth/*` | Login & register pages |
| `resources/views/scan.blade.php` | **The VIN scanner page (camera + manual)** |
| `resources/views/reports/*` | History list + single-report view |
| `public/css/app.css` | All custom styles |
| `database/migrations/2026_05_09_120000_create_vin_reports_table.php` | History table |

## Security notes

- Passwords hashed with bcrypt (rounds = 12)
- Login throttled per email+IP
- CSRF tokens on every form (and auto-attached to jQuery AJAX via `$.ajaxSetup`)
- Reports authorized: `abort_unless($report->user_id === $request->user()->id, 403)` on every access
- Strong-password rule on registration: 8+ chars, mixed case, numbers
- Session regeneration on login & logout

## Browser camera notes

- Camera requires HTTPS in production (browsers block `getUserMedia` on plain HTTP except `localhost`)
- The scanner uses `facingMode: 'environment'` (rear camera) on phones
- OCR runs entirely client-side — nothing leaves the device until the user submits
