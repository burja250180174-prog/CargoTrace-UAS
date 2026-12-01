# CargoTrace

**Global Shipment Visibility & Tracking Platform**

CargoTrace is an end-to-end freight visibility, shipment lifecycle management, and logistics analytics platform built with Laravel 13 (PHP 8.3+), MySQL 8, Blade, Tailwind CSS v4, Chart.js, and Leaflet.js. Designed as a multi-role enterprise logistics web application and Laravel Sanctum REST API, CargoTrace unifies shipment administration, chronological append-only tracking events, deterministic ETA delay scoring, exception management, interactive OpenStreetMap routing, Nominatim geocoding, Open-Meteo weather telemetry, role-scoped analytics dashboards, and near-real-time in-app notifications.

> **Localization & Documentation Policy:** All user-facing web interfaces, validation messages, status labels, charts, maps, and in-app notifications are localized in **Bahasa Indonesia** (enforced at boot in `AppServiceProvider` via `App::setLocale('id')` and `Carbon::setLocale('id')`). In accordance with UAS technical documentation standards, this **`README.md`** and all documentation in [`docs/`](docs/) are written in **English**.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Project Objectives](#2-project-objectives)
3. [Main Features](#3-main-features)
4. [User Roles and Permissions](#4-user-roles-and-permissions)
5. [Technology Stack](#5-technology-stack)
6. [System Requirements](#6-system-requirements)
7. [Installation Instructions](#7-installation-instructions)
8. [Environment Configuration](#8-environment-configuration)
9. [Database Migration and Seeding](#9-database-migration-and-seeding)
10. [Demo Account Information & Security Warning](#10-demo-account-information--security-warning)
11. [How to Run the Application](#11-how-to-run-the-application)
12. [Screenshots](#12-screenshots)
13. [REST API Overview](#13-rest-api-overview)
14. [Authentication and Authorization](#14-authentication-and-authorization)
15. [External API Integrations](#15-external-api-integrations)
16. [Testing Instructions](#16-testing-instructions)
17. [Security Implementation](#17-security-implementation)
18. [Deployment Instructions](#18-deployment-instructions)
19. [Known Limitations](#19-known-limitations)
20. [Future Improvements](#20-future-improvements)
21. [Project Information and Verified Authorship Details](#21-project-information-and-verified-authorship-details)

---

## 1. Project Overview

CargoTrace was developed across Phases 1–8 as a comprehensive logistics tracking system:

- **Phase 1 — Authentication & Role Portals:** Session authentication (`login`, `register`, `logout`, `forgot-password`, `reset-password`), active account verification (`EnsureUserIsActive`), role middleware (`EnsureUserHasRole`), and role-specific dashboards (`admin`, `operator`, `customer`).
- **Phase 2 — Core Logistics & Master Data Management:** Shipments, cargo items (`shipment_items`), carriers (`carriers`), and ports/hubs (`locations`) with Form Request validation and Laravel Policies.
- **Phase 3 — Tracking Lifecycle & Immutable Timeline:** Append-only `tracking_events` enforcing forward-only status transitions (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`), chronological timestamp checks, and row locking (`lockForUpdate`).
- **Phase 4 — ETA Delay Classification, Exceptions & REST API:** Deterministic schedule variance analysis (`EtaService`), configurable `LOW` / `MEDIUM` / `HIGH` delay severity thresholds (`system_settings`), structured exceptions (`OPEN → INVESTIGATING → RESOLVED`), audit logs, and Laravel Sanctum REST API endpoints.
- **Phase 5 — GIS Map, Geocoding & Live Weather:** Leaflet.js + OpenStreetMap route visualization (`ShipmentMapService`), OpenStreetMap Nominatim location lookup & coordinate confirmation (`GeocodingService`), and multi-checkpoint current weather telemetry via Open-Meteo (`WeatherService`).
- **Phase 6 — Analytics Dashboard & Near-Real-Time Notifications:** Role-scoped analytics filters and Chart.js charts (`DashboardService`), database-backed `event_key` deduplication (`NotificationService`), 15-second live polling dropdown (`GET /notifications/feed`), toast stack, and Notification Center.
- **Phase 7, 7.1 & 7.2 — Security Hardening, CSP Verification & Account Security:** Per-request CSP nonces (`SecurityHeaders`), named rate limiters (`AppServiceProvider`), Sanctum token expiration & revocation (`SecurityHelper`), password reset workflow, and authenticated Self-Service Password Change (`GET/PUT /settings/password`).
- **Phase 8 — Final Documentation & Submission Preparation:** Final verification, complete English documentation suite (`README.md`, `docs/*.md`), Mermaid ERD & system architecture diagrams, deployment guide, and Git repository verification.

---

## 2. Project Objectives

1. Deliver centralized shipment visibility across Administrators, Logistics Operators, and Customers.
2. Enforce forward-only shipment lifecycle tracking and immutable historical evidence.
3. Provide deterministic ETA variance calculation and standardized delay severity classification (`LOW`, `MEDIUM`, `HIGH`).
4. Centralize exception reporting, investigation, and resolution workflows alongside tracking timelines.
5. Enrich operational monitoring with OpenStreetMap routes, Nominatim geocoding, and Open-Meteo checkpoint weather context.
6. Protect multi-tenant customer data using strict RBAC, IDOR policies, CSRF protection, CSP nonces, rate limiting, and audit logs.

---

## 3. Main Features

### Authentication & Account Security
- Session-based login, customer registration, and logout.
- Forgot Password request (`GET/POST /forgot-password`) and token-based reset (`GET /reset-password/{token}`, `POST /reset-password`).
- Self-service Change Password (`GET/PUT /settings/password`) accessible to Administrator, Logistics Operator, and Customer roles with current-password verification, strong password policy (`SecurityHelper::passwordRule()`), audit logging (`PASSWORD_CHANGED`), Sanctum token revocation, and other-session invalidation while keeping the active browser session signed in.
- Active user status enforcement (`EnsureUserIsActive`) and immediate token/session revocation on deactivation or role change.
- Rate limiting on login, registration, password reset, password change, and API routes.

### Shipment, Carrier & Location Management
- Shipment CRUD with multi-item cargo manifests (`shipment_items`) and unique auto-generated shipment numbers (`CT-YYYY-XXXXXX`).
- Carrier partner management (`carriers`) with active/inactive state and shipment usage deletion guards.
- Port, airport, and hub location management (`locations`) with WGS-84 latitude/longitude validation and deletion guards.

### Tracking Timeline
- Chronological, append-only `tracking_events` with `NORMAL` and `EXCEPTION` categories.
- Strict forward-only status transition state machine (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`); once `DELIVERED`, status becomes terminal.
- Artisan backfill command `cargotrace:backfill-initial-tracking` (with `--dry-run`) to populate initial `CREATED` events for legacy shipments.

### ETA & Exceptions
- Deterministic delay calculation (`EtaService::calculateDelay`) comparing `estimated_arrival` against `expected_arrival` (`EARLY`, `ON_TIME`, `DELAYED`).
- Admin-configurable delay hour thresholds via `/admin/settings` (`delay_low_max_hours` default `6`, `delay_medium_max_hours` default `24`).
- Exception reporting (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`), severity (`LOW`, `MEDIUM`, `HIGH`), and status workflow (`OPEN → INVESTIGATING → RESOLVED`).

### Map, Geocoding & Weather
- Interactive Leaflet.js map displaying origin, destination, numbered tracking checkpoints, exception pins, and route polyline.
- Nominatim geocoding lookup (`POST /geocode/lookup` and `GET /api/locations/geocode`) with explicit Admin coordinate confirmation (`PATCH /locations/{location}/geocode-confirm`).
- Open-Meteo current weather cards for Origin, Latest Valid Tracking Location, and Destination with 15-minute fresh cache and stale-cache fallback.

### Dashboards, Analytics & Notifications
- Role-specific dashboards (`/admin/dashboard`, `/operator/dashboard`, `/customer/dashboard`) backed by `DashboardService` with date-range presets and cached KPI aggregates.
- Chart.js status distribution, delay breakdown, and shipment trend visualizations (`/dashboard/analytics`).
- In-app notifications (`NotificationService`) with `UNIQUE (user_id, event_key)` deduplication, 15-second live navbar polling (`/notifications/feed`), toast stack, optional muted Web Audio chime, and full Notification Center (`/notifications`).

---

## 4. User Roles and Permissions

| Capability / Module | Administrator (`admin`) | Logistics Operator (`operator`) | Customer (`customer`) |
|---------------------|:---:|:---:|:---:|
| Self-service password change (`/settings/password`) | ✅ | ✅ | ✅ |
| Role dashboard & analytics | ✅ (`/admin/dashboard`) | ✅ (`/operator/dashboard`) | ✅ (`/customer/dashboard`, own data) |
| View shipments (`shipments.index`, `shipments.show`) | ✅ (All) | ✅ (All) | ✅ (Own `customer_id` only) |
| Create & edit shipments (`create`, `store`, `edit`, `update`) | ✅ | ✅ | ❌ |
| Delete shipments (`destroy`) | ✅ | ❌ | ❌ |
| Record tracking events & update ETA | ✅ | ✅ | ❌ |
| View tracking events & timelines | ✅ (All) | ✅ (All) | ✅ (Own shipments only) |
| Create & resolve exceptions | ✅ | ✅ | ❌ |
| View exceptions | ✅ (All) | ✅ (All) | ✅ (Own shipments only) |
| View shipment GIS map & weather cards | ✅ (All) | ✅ (All) | ✅ (Own shipments only) |
| View carriers & locations (`index`, `show`) | ✅ | ✅ | ❌ |
| Create, edit, delete carriers & locations, confirm geocode | ✅ | ❌ | ❌ |
| Trigger geocode lookup (`POST /geocode/lookup`) | ✅ | ✅ | ❌ |
| Geocode API (`GET /api/locations/geocode`) | ✅ | ✅ | ❌ (`LocationPolicy::viewAny`) |
| Weather API (`GET /api/weather` / `GET /weather`) | ✅ | ✅ | ✅ |
| In-app Notification Center & live feed | ✅ (Own) | ✅ (Own) | ✅ (Own) |
| Manage users (`/admin/users`) | ✅ | ❌ | ❌ |
| View audit logs (`/admin/audit-logs`) | ✅ | ❌ | ❌ |
| Manage delay thresholds (`/admin/settings`) | ✅ | ❌ | ❌ |

---

## 5. Technology Stack

| Component | Technology & Verified Constraint / Version |
|-----------|-------------------------------------------|
| Backend Framework | Laravel Framework `^13.17` (verified runtime `13.44.1`) |
| Language | PHP `^8.3` (verified CLI `8.3.37`) |
| Database | MySQL 8.0+ |
| API Authentication | Laravel Sanctum `^4.5` |
| Frontend Templating | Laravel Blade + Vanilla JavaScript |
| CSS Framework | Tailwind CSS `^4.0.0` (`@tailwindcss/vite` `^4.0.0`) |
| Asset Bundler | Vite `^8.0.0` (verified build `8.4.0`) |
| Charts & Maps | Chart.js `^4.6.2`, Leaflet.js `^1.9.4` + OpenStreetMap tiles |
| Geocoding & Weather | OpenStreetMap Nominatim API, Open-Meteo Forecast API |
| Testing & Formatting | PHPUnit `^12.5.12` (verified `12.5.45`), Laravel Pint `^1.27` |

---

## 6. System Requirements

- **PHP:** `>= 8.3` with extensions `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`
- **Composer:** `2.x`
- **Node.js & npm:** Node.js `20 LTS+` and npm `10+` (for Vite asset compilation)
- **Database:** MySQL `8.0+` (note: `phpunit.xml` targets a separate `cargotrace_test` MySQL schema)

---

## 7. Installation Instructions

```bash
# 1. Clone the repository
git clone https://github.com/burja250180174-prog/CargoTrace-UAS.git
cd CargoTrace-UAS

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies
npm install

# 4. Copy environment template and generate application key
cp .env.example .env
php artisan key:generate

# 5. Create MySQL database 'cargotrace' (and 'cargotrace_test' for running tests)
#    Update DB_* credentials in .env, then run migrations & demo seeders:
php artisan migrate --seed

# 6. Build frontend production assets
npm run build

# 7. Link public storage (if needed)
php artisan storage:link
```

---

## 8. Environment Configuration

Use `.env.example` as the safe baseline template. Key environment variables defined in the project:

```dotenv
APP_NAME=CargoTrace
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

BCRYPT_ROUNDS=12

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false          # Set true in production HTTPS
SESSION_SECURE_COOKIE=false    # Set true in production HTTPS
SANCTUM_TOKEN_EXPIRATION=1440

CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=log                # Configure smtp in production for real password reset emails
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

MAP_PROVIDER=OpenStreetMap
MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
MAP_DEFAULT_LATITUDE=-2.5489
MAP_DEFAULT_LONGITUDE=118.0149
MAP_DEFAULT_ZOOM=5

GEOCODING_API_URL=https://nominatim.openstreetmap.org/search
GEOCODING_API_KEY=
GEOCODING_USER_AGENT="CargoTrace/1.0 (university-project)"

WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
WEATHER_API_KEY=
WEATHER_CACHE_TTL_MINUTES=15
WEATHER_AUTO_REFRESH_MINUTES=15
EXTERNAL_API_CA_BUNDLE=
```

Optional threshold fallback variables in `config/cargotrace.php` (overridden by `system_settings` when configured in Admin Settings):
- `CARGOTRACE_DELAY_LOW_MAX_HOURS=6`
- `CARGOTRACE_DELAY_MEDIUM_MAX_HOURS=24`

---

## 9. Database Migration and Seeding

```bash
# Run migrations
php artisan migrate

# Run seeders (DatabaseSeeder invokes UserSeeder, CarrierSeeder, LocationSeeder, ShipmentSeeder, OperationsDemoSeeder)
php artisan db:seed
```

The seeders populate:
- **Users (`UserSeeder`):** 4 demo accounts across `admin`, `operator`, and `customer` roles.
- **Carriers (`CarrierSeeder`):** 5 international carriers (4 active, 1 inactive).
- **Locations (`LocationSeeder`):** 6 ports/terminals with verified WGS-84 coordinates (Tanjung Priok Jakarta, Singapore PSA Tuas, Rotterdam Maasvlakte II, Tokyo Ohi, Los Angeles Pier 400, Tanjung Perak Surabaya).
- **Shipments (`ShipmentSeeder`):** 5 international shipments (`CT-2026-100001` through `CT-2026-100005`) with cargo line items.
- **Operations Data (`OperationsDemoSeeder`):** Default `system_settings` thresholds (`6` and `24` hours), historical `tracking_events`, sample `shipment_exceptions`, `notifications`, and `audit_logs`.

---

## 10. Demo Account Information & Security Warning

> **SECURITY WARNING:** The credentials below exist strictly in `database/seeders/UserSeeder.php` for local development, testing, and UAS demonstration. Never deploy these default accounts with unchanged passwords to a public production server. Disable or rotate credentials immediately before external deployment.

| Role | Name | Email | Password | Status |
|------|------|-------|----------|--------|
| Administrator | Rafi Pratama | `admin@cargotrace.io` | `CargoAdmin!2026` | Active |
| Logistics Operator | Nadia Kusuma | `operator@cargotrace.io` | `CargoOperator!2026` | Active |
| Customer | Daniel Tanuwijaya | `customer@cargotrace.io` | `CargoCustomer!2026` | Active |
| Customer | Clara Wijaya | `acme@cargotrace.io` | `CargoCustomer!2026` | Active |

---

## 11. How to Run the Application

```bash
# Start Laravel development server
php artisan serve --host=127.0.0.1 --port=8000

# Optional: run Vite dev server alongside Laravel during frontend development
npm run dev
```

Open `http://127.0.0.1:8000` in your browser. Registered routes can be listed with `php artisan route:list --except-vendor` (99 routes total).

---

## 12. Screenshots

Actual browser screenshots have not been saved into the repository yet. To complete the visual UAS portfolio, run the local server, log into each screen below, capture PNG screenshots, and store them in `docs/screenshots/`:

| Target Screen | Route | Recommended Filename | Status |
|---------------|-------|----------------------|--------|
| Login & Role Access | `/login` | `docs/screenshots/01-login.png` | Placeholder (capture needed) |
| Forgot Password & Reset Form | `/forgot-password` | `docs/screenshots/02-forgot-password.png` | Placeholder (capture needed) |
| Administrator Analytics Dashboard | `/admin/dashboard` | `docs/screenshots/03-admin-dashboard.png` | Placeholder (capture needed) |
| Operator Dashboard & Shipments List | `/operator/dashboard`, `/shipments` | `docs/screenshots/04-shipments-index.png` | Placeholder (capture needed) |
| Shipment Detail, Timeline, Map & Weather | `/shipments/{id}` | `docs/screenshots/05-shipment-detail-map-weather.png` | Placeholder (capture needed) |
| Exception Management Detail | `/exceptions/{id}` | `docs/screenshots/06-exception-detail.png` | Placeholder (capture needed) |
| Notification Center & Navbar Feed | `/notifications` | `docs/screenshots/07-notifications.png` | Placeholder (capture needed) |
| Self-Service Change Password | `/settings/password` | `docs/screenshots/08-change-password.png` | Placeholder (capture needed) |

---

## 13. REST API Overview

All API endpoints are defined in `routes/api.php` and wrapped in JSON envelopes (`{ "success": true|false, "message": "...", "data": ... }`). Complete schemas and examples are documented in [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) and bundled in [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json).

| Method | Endpoint | Access / Policy | Description |
|--------|----------|-----------------|-------------|
| `GET` | `/api/health` | Public | Service health check |
| `POST` | `/api/register` | Public (throttled) | Register new `customer` user + Sanctum token |
| `POST` | `/api/login` | Public (throttled) | Issue Sanctum bearer token |
| `POST` | `/api/logout` | `auth:sanctum`, `active` | Revoke current bearer token |
| `GET` | `/api/user` | `auth:sanctum`, `active` | Return authenticated user profile |
| `GET` | `/api/shipments` | `auth:sanctum`, `active` | Paginated shipments (customer-scoped for customers) |
| `POST` | `/api/shipments` | Admin, Operator | Create shipment + items + initial tracking event |
| `GET` | `/api/shipments/{shipment}` | Policy (`view`) | Full shipment details with items, events, exceptions |
| `PUT/PATCH` | `/api/shipments/{shipment}` | Admin, Operator | Update shipment metadata & items |
| `PATCH` | `/api/shipments/{shipment}/eta` | Admin, Operator | Update ETA & recompute delay severity |
| `DELETE` | `/api/shipments/{shipment}` | Admin only | Delete shipment |
| `GET` | `/api/shipments/{shipment}/tracking` | Policy (`view`) | List chronological tracking events |
| `POST` | `/api/shipments/{shipment}/tracking` | Admin, Operator | Append tracking event with lifecycle validation |
| `GET` | `/api/shipments/{shipment}/map` | Policy (`view`) | Build Leaflet route, origin, destination & markers payload |
| `GET` | `/api/locations/geocode` | Admin, Operator (`LocationPolicy::viewAny`) | Search Nominatim coordinates (`?query=...`) |
| `GET` | `/api/weather` | `auth:sanctum`, `active` | Fetch Open-Meteo weather (`?latitude=...&longitude=...`) |
| `GET` | `/api/shipments/{shipment}/exceptions` | Policy (`view`) | List exceptions for shipment |
| `POST` | `/api/shipments/{shipment}/exceptions` | Admin, Operator | Report exception + optional timeline event |
| `PATCH` | `/api/exceptions/{exception}` | Admin, Operator | Update exception status (`OPEN` / `INVESTIGATING` / `RESOLVED`) |
| `GET` | `/api/carriers` | Admin, Operator | Paginated carrier list |
| `POST` | `/api/carriers` | Admin only | Create carrier |
| `GET` | `/api/locations` | Admin, Operator | Paginated location list |
| `POST` | `/api/locations` | Admin only | Create location |

---

## 14. Authentication and Authorization

- **Web Guard (`web`):** Database-backed PHP sessions (`SESSION_DRIVER=database`, `120` min lifetime, `http_only=true`, `same_site=lax`, `encrypt` and `secure` enabled automatically when `APP_ENV=production` or set via env).
- **API Guard (`auth:sanctum`):** Personal access tokens stored as SHA-256 hashes in `personal_access_tokens` with default 1,440-minute expiration (`SANCTUM_TOKEN_EXPIRATION`).
- **Active Account Enforcement:** `EnsureUserIsActive` rejects deactivated accounts across both web and API requests and invokes `SecurityHelper::revokeAllAccess()`.
- **Authorization:** Middleware (`role:admin`, `role:admin,operator`, `role:customer`) + Laravel Policies (`ShipmentPolicy`, `TrackingEventPolicy`, `ShipmentExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `UserPolicy`) + Gates defined in `AppServiceProvider`.
- **Credential Rotation:** Password reset (`POST /reset-password`) revokes all tokens and sessions; Self-Service Password Change (`PUT /settings/password`) revokes all Sanctum tokens and other sessions while preserving and regenerating the current browser session.

---

## 15. External API Integrations

| Service | Provider | Implementation | Notes |
|---------|----------|----------------|-------|
| Map Tiles | OpenStreetMap (`tile.openstreetmap.org`) | Leaflet.js client + `SecurityHeaders` `img-src` | Default view centered on Indonesia (`-2.5489, 118.0149`, zoom `5`) |
| Geocoding | OpenStreetMap Nominatim | `GeocodingService` | 1 req/sec throttle (`Cache::lock` / pacing), 30-min cache, custom `User-Agent`, connects server-side |
| Weather Telemetry | Open-Meteo Forecast API | `WeatherService` | 15-min fresh cache + stale fallback cache, connects server-side with `connect_timeout=3s`, `timeout=8s` |
| SSL CA Handling | `composer/ca-bundle` | `ResolvesExternalHttp` | Supports optional `EXTERNAL_API_CA_BUNDLE` override on Windows/Laragon |

---

## 16. Testing Instructions

Ensure MySQL 8 is running and test database `cargotrace_test` is configured as specified in `phpunit.xml`:

```bash
# Run full PHPUnit test suite
php artisan test

# Run Laravel Pint code style verification
php vendor/bin/pint --test

# Validate composer.json & check advisories
composer validate
composer audit

# Check npm advisories & build production frontend assets
npm audit
npm run build
```

**Automated Test Coverage (`tests/Unit` + `tests/Feature` — verified 67 tests, 1,142 assertions):**
- `tests/Unit/ExampleTest.php`, `tests/Unit/SecurityHelperTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/AuthAndRoleAccessTest.php`
- `tests/Feature/Phase2CoreManagementTest.php`
- `tests/Feature/Phase3TrackingLifecycleTest.php`
- `tests/Feature/Phase3To6WorkflowAndApiTest.php`
- `tests/Feature/Phase4EtaDelayExceptionApiTest.php`
- `tests/Feature/Phase5MapGeocodeWeatherTest.php`
- `tests/Feature/Phase6AnalyticsFilterNotificationTest.php`
- `tests/Feature/Phase6EnhancedNotificationsTest.php`
- `tests/Feature/Phase7SecurityAndReliabilityTest.php`
- `tests/Feature/Phase71VerificationTest.php`
- `tests/Feature/Phase72PasswordChangeTest.php`

---

## 17. Security Implementation

| Control | Implementation Details |
|---------|------------------------|
| Password Hashing | Bcrypt (`BCRYPT_ROUNDS=12` in production/example; `4` in `phpunit.xml`) |
| Password Policy | `SecurityHelper::passwordRule()`: min 8 chars, letters, mixed case, numbers |
| HTTP Security Headers | `SecurityHeaders`: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Cross-Origin-Opener-Policy: same-origin`, `X-Permitted-Cross-Domain-Policies: none`, `Strict-Transport-Security` (HTTPS) |
| Content Security Policy | Web routes use per-request CSP nonces (`Vite::useCspNonce()`), `frame-ancestors 'none'`, `object-src 'none'`; API routes enforce `default-src 'none'; frame-ancestors 'none'` and `Cache-Control: no-store, private` |
| CSRF & XSS | Laravel CSRF middleware on web mutations; Blade `{{ }}` escaping throughout; safe DOM `textContent` construction in `resources/js/app.js` |
| SQL Injection & Mass Assignment | Parameterized Eloquent queries, `SecurityHelper::likePattern()` wildcard escaping, explicit `#[Fillable]` attributes on models |
| Rate Limiting (`AppServiceProvider` & routes) | `login` (`5/min` per email+IP, `25/min` per IP), `register` (`10/min` per IP), `password-reset` (`5/min` per email+IP, `15/min` per IP), `password-change` (`5/min` per user+IP, `15/min` per IP), `api-authenticated` (`120/min` per user), `geocode` (`20/min`), `weather` (`30/min`), `notifications/feed` (`60/min`) |
| Audit Logging | `AuditLogService` writes immutable rows to `audit_logs` without storing passwords or tokens |

---

## 18. Deployment Instructions

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for the complete server provisioning, Nginx TLS setup, queue/scheduler configuration, environment checklist, and backup instructions.

---

## 19. Known Limitations

1. **Mail Driver in Local Setup:** `.env.example` uses `MAIL_MAILER=log`; production deployment requires configuring SMTP credentials so password reset emails actually deliver to users.
2. **Database Polling vs WebSockets:** In-app notifications poll `GET /notifications/feed` every 15 seconds while the browser tab is visible rather than pushing over WebSockets.
3. **Public OSM & Nominatim Policies:** Production deployment under higher traffic should use commercial or self-hosted tile/geocoding endpoints to respect OpenStreetMap tile and Nominatim (1 req/sec) usage policies.
4. **No Document/Photo Uploads:** Shipments and exceptions currently track structured text metadata without file attachment uploads.
5. **Laravel Default Password Reset Email Template:** Uses Laravel's built-in `ResetPassword` notification mail template rather than a custom CargoTrace-branded HTML email template.
6. **Public Hosting Status:** CargoTrace is prepared for production deployment and has **not** yet been deployed to an external public server.

---

## 20. Future Improvements

1. Add custom CargoTrace-branded Blade password reset & exception alert email templates.
2. Add WebSocket real-time notification broadcasting via Laravel Reverb.
3. Support PDF/CSV shipment and analytics exports plus bill-of-lading attachment uploads.
4. Add two-factor authentication (TOTP) for Administrator and Operator accounts.
5. Integrate Redis for cache, session, and queue workloads on multi-worker deployments.
6. Add a dedicated automated end-to-end test file specifically asserting the full browser/mail token reset consumption flow (`tests/Feature/` currently tests `/forgot-password` rate limit and Sanctum revocation on reset in `Phase7SecurityAndReliabilityTest.php` and `Phase71VerificationTest.php`).

---

## 21. Project Information and Verified Authorship Details

- **Project Name:** CargoTrace — Global Shipment Visibility & Tracking Platform
- **Project Directory:** `D:\Projects\CargoTrace`
- **Target GitHub Repository:** `https://github.com/burja250180174-prog/CargoTrace-UAS.git`
- **Documentation & Diagrams:**
  - [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)
  - [`docs/SYSTEM_ARCHITECTURE.md`](docs/SYSTEM_ARCHITECTURE.md)
  - [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md)
  - [`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md)
  - [`docs/ERD.md`](docs/ERD.md)
  - [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md)
  - [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json)
