# CargoTrace

CargoTrace is a Laravel-based global shipment visibility and tracking platform for logistics staff and customers.

## Features

- Role-based access for administrator, logistics operator, and customer.
- Shipment lifecycle with server-side transition validation.
- Carrier, location, shipment item, tracking event, and shipment exception data.
- Chronological tracking timeline and Leaflet/OpenStreetMap route map.
- Dashboard network map refreshed from authorized shipment data and a cached logistics RSS news panel (30-minute default, configurable with `NEWS_CACHE_MINUTES`).
- Deterministic ETA/delay calculation with configurable thresholds.
- Web dashboard with status/carrier charts and server-side search/filter/pagination.
- REST API using Laravel Sanctum, validation, authorization, and JSON error responses.
- OpenStreetMap Nominatim geocoding and Open-Meteo weather integrations with timeout/error handling.
- In-app notifications and audit logs for important changes.
- Staff-only exception creation and shipment editing, admin-only shipment deletion, and item-level cargo details.
- Destination/current-location weather cards and authenticated location geocoding; both integrations are contextual and never treated as delay evidence.
- Shared tracking and exception services used by web and API controllers, with delivered shipments locked against new events or status changes.

## Requirements

- PHP 8.3+
- Composer
- Laravel 12
- MySQL 8+
- Sanctum

## Setup

1. Open this project directory in VS Code/terminal.
2. Copy `.env.example` to `.env` if needed and configure MySQL.
3. Install PHP dependencies if `vendor/` is missing:
   ```bash
   composer install
   php artisan key:generate
   ```
4. Run migrations and demo seeders:
   ```bash
   php artisan migrate --seed
   ```
   To add the separate set of 40 international demo shipments without deleting existing data:
   ```bash
   php artisan db:seed --class=DemoShipmentSeeder
   ```
5. Start the application:
   ```bash
   php artisan serve
   ```

### Group scenario configuration

Set these values in `.env`, then clear cached configuration when required with `php artisan config:clear`:

| Variable | Default | Purpose |
| --- | --- | --- |
| `CARGOTRACE_GROUP_NAME` | `CargoTrace UAS Group` | Group name shown in admin configuration |
| `CARGOTRACE_DELAY_THRESHOLD_HOURS` | `12` | Scenario delay threshold in hours |
| `CARGOTRACE_MAIN_ROUTE` | `Southeast Asia -> Europe` | Main route in the group scenario |
| `CARGOTRACE_MAIN_EXCEPTION` | `CUSTOMS_HOLD` | Main exception type in the scenario |
| `CARGOTRACE_KPI` | `on_time_delivery_rate` | Dashboard KPI (`on_time_delivery_rate`, `delayed_shipment_rate`, `open_exceptions`, or `total_shipments`) |

The scenario summary is displayed on Admin Configuration. The selected KPI is highlighted on the dashboard.

## Demo accounts

All passwords are `password`:

- Administrator: `admin@cargotrace.test`
- Operator: `operator@cargotrace.test`
- Customer: `customer@cargotrace.test`

## Tests

```bash
php artisan test
```

The test suite covers web/API login and logout, shipment CRUD authorization and validation, tracking lifecycle and event ordering, exception visibility and resolution, configurable delay severity, external API success/failure, item persistence, and idempotent demo seeding.

Run all tests with:

```bash
php artisan test
```

Compile Blade views without Vite/npm with:

```bash
php artisan view:cache
```

The demo seed includes international routes such as Jakarta–Rotterdam via Dubai and Singapore–Los Angeles. Coordinates and shipment data are synthetic examples.

## API

Base URL: `http://127.0.0.1:8000/api`

Authentication:

- `POST /register`
- `POST /login`
- `POST /logout`
- `GET /user`

Shipments:

- `GET /shipments`
- `POST /shipments`
- `GET /shipments/{id}`
- `PUT/PATCH /shipments/{id}`
- `DELETE /shipments/{id}`
- `GET /shipments/{id}/tracking`
- `POST /shipments/{id}/tracking`
- `GET /shipments/{id}/exceptions`
- `POST /shipments/{id}/exceptions`
- `PATCH /exceptions/{id}`

Resources and integrations:

- `GET/POST /carriers`
- `GET/POST /locations`
- `GET /external/geocode?q={query}`
- `GET /external/weather?latitude={lat}&longitude={lng}`

Send `Authorization: Bearer {token}` for protected endpoints. Import `docs/postman_collection.json` into Postman.

## Delay rules

ETA is based on the latest valid tracking event estimate or the shipment's expected arrival. Delay starts only when ETA is after expected arrival. Severity is configurable:

- 0–6 hours: LOW
- over 6–24 hours: MEDIUM
- over 24 hours: HIGH

Weather data is displayed as contextual external data and is not automatically considered a verified delay prediction.
Tracking ETA delay notifications include the calculated severity. They do not create an exception automatically; staff must choose and create an exception type.

## Deployment and security

- Never commit `.env` or API credentials.
- Use HTTPS in production.
- Run `php artisan optimize` and configure storage/cache queues as needed.
- Configure MySQL backup, web-server permissions, and environment variables on the deployment host.

### cPanel / shared hosting

Panduan pemula berbahasa Indonesia: [docs/hosting-cpanel-id.md](docs/hosting-cpanel-id.md).

Use a hosting plan with PHP 8.3+, Composer access (or a way to upload Composer's production dependencies), MySQL 8+, and the PHP extensions required by Laravel. Select PHP 8.3 or newer for the domain in cPanel.

1. Create a production MySQL database and user in cPanel, and grant that user access to the database.
2. Upload the Laravel project to a directory outside the web document root, for example `/home/ACCOUNT/cargotrace`. Do not put `.env`, `artisan`, `vendor`, or the application source in `public_html`.
3. Set the domain's document root to the project's `public` directory (for example `/home/ACCOUNT/cargotrace/public`). If the host does not allow changing the document root, keep the Laravel project outside `public_html`, copy only the contents of its `public` directory into `public_html`, and update `public_html/index.php` to load `vendor/autoload.php` and `bootstrap/app.php` from the project directory. Do not expose the Laravel project root as the public document root.
4. In the project directory, install production dependencies over SSH if available:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   The current Blade templates load the checked-in CSS and JavaScript directly from `public/css` and `public/js`; they do not use Vite's `@vite` directive, so `public/build` is not required for the current UI. If a future change adds `@vite`, build the assets with Node.js and upload `public/build`.
5. Create the production `.env` in the project directory. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the HTTPS domain, and the cPanel MySQL host, database name, username, and password. Generate `APP_KEY` once with `php artisan key:generate`; keep the same key for later deployments.
6. Run the initial database migration and prepare Laravel's production caches:
   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```
   Do not run `php artisan migrate --seed` on a public production site: the demo seeder creates accounts with the known password `password`. Use the demo seeders only with a disposable demo database.
   If using the `public_html` fallback, ensure any public storage link is created in `public_html` and points to the project's `storage/app/public`.
7. Ensure the PHP process can write to `storage` and `bootstrap/cache` using the permissions recommended by the host. Do not use world-writable permissions such as `777`.
8. Enable HTTPS in cPanel, then verify the home page, login, database-backed pages, and static assets. Check `storage/logs/laravel.log` if an error occurs, without sharing secrets from `.env`.

## Attribution

- Cargo ship hero photo by Elijah Mears via Unsplash
- Laravel and Sanctum
- Leaflet.js
- OpenStreetMap and Nominatim
- Open-Meteo
- Chart.js
- Supply Chain Dive RSS feed (attributed in the dashboard news panel)

## Known limitations and future work

- The application has not been deployed to a public host; a hosting provider, domain, production database, and the cPanel deployment steps above still need to be configured before sharing a live URL.
- Email notification delivery, automated GitHub deployment, and Docker packaging are not configured.
- The seed data is synthetic and intended for demonstration; replace it with the group's documented scenario before the UAS demo.
- Weather is contextual only and must not be presented as proof of a predicted delay.
