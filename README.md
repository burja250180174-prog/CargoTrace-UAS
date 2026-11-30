# CargoTrace

**Global Shipment Visibility & Tracking Platform**

CargoTrace is a full-stack enterprise logistics web application and Sanctum-authenticated REST API built with Laravel 13, MySQL 8, Tailwind CSS, Chart.js, and Leaflet.js. It unifies shipment lifecycle management, forward-only tracking milestones, deterministic ETA delay classification, collaborative exception handling, interactive OpenStreetMap routing, Open-Meteo weather telemetry, role-scoped analytics dashboards, and near-real-time in-app notifications.

> **Localization Policy:** All user-facing web interfaces, validation messages, operational labels, charts, and in-app notifications are written in **Bahasa Indonesia** (`APP_LOCALE=id`). All technical documentation under [`docs/`](docs/) and this `README.md` are written in **English**.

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
10. [Running the Application](#10-running-the-application)
11. [Demo Account Information](#11-demo-account-information)
12. [Project Directory Structure](#12-project-directory-structure)
13. [REST API Overview](#13-rest-api-overview)
14. [Authentication and Authorization](#14-authentication-and-authorization)
15. [External API Integrations](#15-external-api-integrations)
16. [Testing Instructions](#16-testing-instructions)
17. [Security Implementation](#17-security-implementation)
18. [Deployment Instructions](#18-deployment-instructions)
19. [Known Limitations](#19-known-limitations)
20. [Future Improvements](#20-future-improvements)
21. [Screenshots](#21-screenshots)
22. [Project Information and Authorship](#22-project-information-and-authorship)
23. [Credits and Attribution](#23-credits-and-attribution)

---

## 1. Project Overview

CargoTrace was built as a university final project (UAS) demonstrating a production-quality, multi-role logistics platform. The application covers the complete freight monitoring lifecycle — from shipment registration and carrier assignment through real-time tracking, GIS map visualization, delay detection, exception management, analytics, and secure account management.

The project was implemented in seven phases:

| Phase | Description |
|-------|-------------|
| Phase 1 | Authentication, Account Security & Role Portals |
| Phase 2 | Core Logistics & Master Data Management |
| Phase 3 | Tracking Events, Timeline & Lifecycle Transitions |
| Phase 4 | ETA Calculation, Delay Classification, Exceptions & REST API |
| Phase 5 | Interactive GIS Map, Geocoding & Live Weather Telemetry |
| Phase 6 | Analytics Dashboard & Near-Real-Time Notification System |
| Phase 7 | Security Hardening, Automated Testing & Application Reliability |
| Phase 7.1 | Final CSP Verification & Browser Regression Testing |
| Phase 7.2 | Self-Service Password Change Feature |

---

## 2. Project Objectives

1. Build a maintainable, production-quality Laravel application following best practices.
2. Implement strict role-based access control (RBAC) with customer data isolation.
3. Provide chronological, append-only shipment tracking with state-machine lifecycle enforcement.
4. Integrate GIS mapping (Leaflet + OpenStreetMap), geocoding (Nominatim), and live weather (Open-Meteo).
5. Deliver a Sanctum-authenticated REST API consumed by external clients.
6. Implement comprehensive automated testing with PHPUnit.
7. Apply production-grade security: CSP headers, CSRF, XSS prevention, SQL injection prevention, rate limiting, session management, and audit logging.

---

## 3. Main Features

### Authentication & Account Security
- Session-based login and registration with password strength enforcement.
- Forgot Password with secure email token (SHA-256 hashed, 60-minute expiry).
- Self-service Change Password for all roles with current-password verification.
- Session revocation on password change; Sanctum token revocation.
- Active-account enforcement (`EnsureUserIsActive` middleware).
- Authentication rate limiting (5 attempts / minute per IP).

### Shipment Management
- Full CRUD for shipments with shipment number generation.
- Multi-item cargo manifests (`shipment_items`).
- Carrier partner management (`carriers`).
- Port/hub location management (`locations`) with coordinate support.
- Shipment lifecycle validation (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`).

### Tracking
- Chronological, append-only tracking events.
- State-machine validation: transitions can only advance forward.
- Current location resolution from the most recent tracking event.
- Full tracking timeline with timestamps, locations, and descriptions.

### ETA & Exception Management
- Deterministic ETA delay scoring (`EtaService`).
- Configurable delay thresholds: `LOW`, `MEDIUM`, `HIGH` (via `system_settings`).
- Exception lifecycle: `OPEN → INVESTIGATING → RESOLVED`.
- Exception detail pages with resolution notes and audit trail.

### GIS Map & Weather
- Interactive Leaflet.js route map showing origin, destination, and tracking checkpoints.
- Nominatim geocoding for location coordinate lookup with confirmation workflow.
- Open-Meteo weather cards for origin, current location, and destination.
- 15-minute server-side weather cache.

### Analytics Dashboard
- Role-scoped dashboards: Administrator, Logistics Operator, Customer.
- Chart.js bar, line, and pie charts for shipment statistics.
- KPI cards: total shipments, delayed shipments, open exceptions, delivered count.
- Advanced search, filters, and server-side pagination.

### Notification System
- In-app notification system with event-key deduplication.
- 15-second live navbar polling dropdown.
- Toast notification stack for immediate alerts.
- Notification Center with read/unread management.
- Mark individual or all notifications as read.

### Security
- Content Security Policy (CSP) with per-request nonces.
- Security headers: HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy.
- CSRF protection on all state-changing requests.
- Blade output escaping for XSS prevention.
- Parameterized query binding for SQL injection prevention.
- Rate limiting: login (5/min), registration (10/min), password change (5/min), API (60/min).
- Audit log for all sensitive operations (no passwords or tokens stored).
- Policy-based IDOR protection for all resources.

---

## 4. User Roles and Permissions

| Feature | Administrator | Logistics Operator | Customer |
|---------|:---:|:---:|:---:|
| View own profile / change password | ✅ | ✅ | ✅ |
| View dashboard | ✅ | ✅ | ✅ (own shipments) |
| Manage users | ✅ | ❌ | ❌ |
| Manage carriers | ✅ | ✅ | ❌ |
| Manage locations | ✅ | ✅ | ❌ |
| Create/update/delete shipments | ✅ | ✅ | ❌ |
| View shipments | ✅ | ✅ | ✅ (own only) |
| Add tracking events | ✅ | ✅ | ❌ |
| View tracking timeline | ✅ | ✅ | ✅ (own) |
| Manage exceptions | ✅ | ✅ | ❌ |
| View exceptions | ✅ | ✅ | ✅ (own) |
| View map & weather | ✅ | ✅ | ✅ (own) |
| View analytics | ✅ | ✅ | ✅ (own) |
| View audit logs | ✅ | ❌ | ❌ |
| System settings | ✅ | ❌ | ❌ |
| REST API access | ✅ | ✅ | ✅ |

---

## 5. Technology Stack

| Layer | Technology |
|-------|-----------|
| Backend Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL 8.0+ |
| ORM | Eloquent ORM |
| Authentication | Laravel Session Auth + Laravel Sanctum (API) |
| Frontend | Blade Templates + Tailwind CSS v3 |
| Charts | Chart.js v4 |
| Maps | Leaflet.js v1.9 + OpenStreetMap tiles |
| Asset Bundler | Vite 6 |
| Testing | PHPUnit 12 |
| Code Style | Laravel Pint |
| Geocoding | OpenStreetMap Nominatim |
| Weather | Open-Meteo API |
| Package Manager | Composer 2 (PHP) + npm (Node.js) |

---

## 6. System Requirements

| Requirement | Minimum Version |
|-------------|----------------|
| PHP | 8.3 |
| Composer | 2.3 |
| Node.js | 20 LTS |
| npm | 10 |
| MySQL | 8.0 |
| Web Server | Nginx / Apache (or `php artisan serve`) |
| OS | Windows 10/11, Ubuntu 22.04+, macOS 13+ |

**Required PHP extensions:** `BCMath`, `Ctype`, `Fileinfo`, `JSON`, `Mbstring`, `OpenSSL`, `PDO`, `PDO_MySQL`, `Tokenizer`, `XML`, `cURL`

---

## 7. Installation Instructions

### Step 1: Clone the Repository

```bash
git clone https://github.com/<your-username>/CargoTrace.git
cd CargoTrace
```

### Step 2: Install PHP Dependencies

```bash
composer install
```

### Step 3: Install Node.js Dependencies

```bash
npm install
```

### Step 4: Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database credentials and optional API keys (see [Environment Configuration](#8-environment-configuration)).

### Step 5: Create the Database

```sql
CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 6: Run Migrations and Seeders

```bash
php artisan migrate --seed
```

### Step 7: Build Frontend Assets

```bash
npm run build
```

### Step 8: Create Storage Symlink

```bash
php artisan storage:link
```

---

## 8. Environment Configuration

Copy `.env.example` to `.env` and configure the following variables:

```dotenv
APP_NAME=CargoTrace
APP_ENV=local          # Change to: production
APP_KEY=               # Generated by: php artisan key:generate
APP_DEBUG=true         # Change to: false in production
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=

# Session
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false     # Set true in production (HTTPS required)
SESSION_ENCRYPT=false           # Set true in production

# Sanctum
SANCTUM_TOKEN_EXPIRATION=1440   # Minutes (24 hours)

# Mail (for password reset)
MAIL_MAILER=log                 # Use smtp in production
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Map (Leaflet + OpenStreetMap — no API key required)
MAP_PROVIDER=OpenStreetMap
MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
MAP_DEFAULT_LATITUDE=-2.5489
MAP_DEFAULT_LONGITUDE=118.0149
MAP_DEFAULT_ZOOM=5

# Geocoding (Nominatim — no API key required)
GEOCODING_API_URL=https://nominatim.openstreetmap.org/search
GEOCODING_USER_AGENT="CargoTrace/1.0 (university-project)"

# Weather (Open-Meteo — no API key required)
WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
WEATHER_CACHE_TTL_MINUTES=15
```

---

## 9. Database Migration and Seeding

```bash
# Run all migrations
php artisan migrate

# Run migrations and seed demo data
php artisan migrate --seed

# Reset and re-seed (WARNING: destroys all existing data)
php artisan migrate:fresh --seed
```

The database seeder creates:
- 4 demo user accounts (1 Admin, 1 Operator, 2 Customers).
- Sample carriers and locations.
- Sample shipments with tracking events and exceptions.

---

## 10. Running the Application

### Development Server

```bash
php artisan serve
```

Visit: `http://127.0.0.1:8000`

### Development Build with Hot Reload

```bash
npm run dev
```

### Production Build

```bash
npm run build
```

---

## 11. Demo Account Information

> **⚠ Security Warning:** These credentials are for local development and testing only. Change all passwords before any public deployment.

| Role | Name | Email | Password |
|------|------|-------|----------|
| Administrator | Rafi Pratama | admin@cargotrace.io | `CargoAdmin!2026` |
| Logistics Operator | Nadia Kusuma | operator@cargotrace.io | `CargoOperator!2026` |
| Customer | Daniel Tanuwijaya | customer@cargotrace.io | `CargoCustomer!2026` |
| Customer | Clara Wijaya | acme@cargotrace.io | `CargoCustomer!2026` |

---

## 12. Project Directory Structure

```
CargoTrace/
├── app/
│   ├── Console/Commands/          # Artisan commands
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             # Admin-only controllers
│   │   │   ├── Api/               # REST API controllers
│   │   │   ├── Auth/              # Authentication controllers
│   │   │   ├── Customer/          # Customer dashboard
│   │   │   └── Operator/          # Operator dashboard
│   │   ├── Middleware/            # Custom middleware
│   │   ├── Requests/              # Form request validation
│   │   └── Resources/             # API resource transformers
│   ├── Models/                    # Eloquent models
│   ├── Policies/                  # Authorization policies
│   ├── Providers/                 # Service providers
│   ├── Services/                  # Business logic services
│   ├── Support/                   # Helpers (SecurityHelper, CargoLabels)
│   └── View/Components/           # Blade components
├── database/
│   ├── factories/                 # Model factories for testing
│   ├── migrations/                # Database migrations
│   └── seeders/                   # Database seeders
├── docs/
│   ├── ARCHITECTURE.md            # System architecture
│   ├── API_DOCUMENTATION.md       # REST API reference
│   ├── DATA_DICTIONARY.md         # Database schema reference
│   ├── DEPLOYMENT.md              # Production deployment guide
│   ├── ERD.md                     # Entity Relationship Diagram
│   ├── SYSTEM_ARCHITECTURE.md     # System architecture diagrams
│   └── CargoTrace.postman_collection.json
├── lang/id/                       # Indonesian localization
├── resources/
│   ├── css/                       # Tailwind CSS entry point
│   ├── js/                        # JavaScript entry points
│   └── views/                     # Blade templates
├── routes/
│   ├── api.php                    # API routes
│   └── web.php                    # Web routes
├── tests/
│   ├── Feature/                   # Feature tests (PHPUnit)
│   └── Unit/                      # Unit tests (PHPUnit)
├── .env.example                   # Environment template
├── composer.json
├── package.json
├── phpunit.xml
└── vite.config.js
```

---

## 13. REST API Overview

Base URL: `http://localhost:8000/api`

Authentication: `Bearer {token}` via Laravel Sanctum.

Obtain a token via `POST /api/login`.

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|:---:|
| `GET` | `/api/health` | Health check | No |
| `POST` | `/api/login` | Obtain Sanctum token | No |
| `POST` | `/api/register` | Register new account | No |
| `POST` | `/api/logout` | Revoke current token | Yes |
| `GET` | `/api/user` | Current authenticated user | Yes |
| `GET` | `/api/shipments` | List shipments (paginated) | Yes |
| `POST` | `/api/shipments` | Create shipment | Yes (Admin/Op) |
| `GET` | `/api/shipments/{id}` | Get shipment details | Yes |
| `PUT` | `/api/shipments/{id}` | Update shipment | Yes (Admin/Op) |
| `DELETE` | `/api/shipments/{id}` | Delete shipment | Yes (Admin) |
| `PATCH` | `/api/shipments/{id}/eta` | Update ETA | Yes (Admin/Op) |
| `GET` | `/api/shipments/{id}/tracking` | List tracking events | Yes |
| `POST` | `/api/shipments/{id}/tracking` | Add tracking event | Yes (Admin/Op) |
| `GET` | `/api/shipments/{id}/exceptions` | List exceptions | Yes |
| `POST` | `/api/shipments/{id}/exceptions` | Report exception | Yes (Admin/Op) |
| `PATCH` | `/api/exceptions/{id}` | Update exception status | Yes (Admin/Op) |
| `GET` | `/api/shipments/{id}/map` | Shipment map data | Yes |
| `GET` | `/api/weather` | Weather for coordinates | Yes |
| `GET` | `/api/locations/geocode` | Geocode location search | Yes |
| `GET` | `/api/carriers` | List carriers | Yes |
| `POST` | `/api/carriers` | Create carrier | Yes (Admin) |
| `GET` | `/api/locations` | List locations | Yes |
| `POST` | `/api/locations` | Create location | Yes (Admin/Op) |

For detailed request/response schemas, see [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md).

A Postman collection is available at [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json).

---

## 14. Authentication and Authorization

### Web Authentication (Session-based)
- Login at `/login` using email and password.
- Laravel's built-in CSRF protection applies to all state-changing requests.
- Sessions use the database driver with 120-minute lifetime.
- Session cookies are `HttpOnly` and `SameSite=Lax` by default.
- In production: `SESSION_SECURE_COOKIE=true` requires HTTPS.

### API Authentication (Laravel Sanctum)
- Obtain a token: `POST /api/login` → returns `{ "token": "..." }`.
- Include `Authorization: Bearer <token>` in all subsequent API requests.
- Tokens expire after 1440 minutes (24 hours) by default.
- Tokens are revoked on password change and logout.

### Role-Based Access Control
- Three roles: `admin`, `operator`, `customer`.
- Enforced by `EnsureUserHasRole` middleware and Laravel Policies.
- Customer data isolation enforced at Policy level (customers can only access their own records).

---

## 15. External API Integrations

### OpenStreetMap + Leaflet.js
- **Purpose:** Interactive route and checkpoint map rendering.
- **API Key:** Not required (open tile server).
- **Tile URL:** `https://tile.openstreetmap.org/{z}/{x}/{y}.png`
- **Attribution required** per OSM usage policy.

### Nominatim Geocoding
- **Purpose:** Coordinate lookup for port/hub location names.
- **API Key:** Not required.
- **URL:** `https://nominatim.openstreetmap.org/search`
- **Rate limit:** 1 request/second per OSM Nominatim usage policy.
- **User-Agent:** Configured via `GEOCODING_USER_AGENT` in `.env`.

### Open-Meteo Weather
- **Purpose:** Current weather data at shipment checkpoints.
- **API Key:** Not required.
- **URL:** `https://api.open-meteo.com/v1/forecast`
- **Caching:** Server-side 15-minute cache (`WEATHER_CACHE_TTL_MINUTES`).
- **Error handling:** Graceful fallback if the API is unavailable.

---

## 16. Testing Instructions

```bash
# Run all tests
php artisan test

# Run a specific test file
php artisan test tests/Feature/AuthAndRoleAccessTest.php

# Run with coverage (requires Xdebug or PCOV)
php artisan test --coverage
```

### Test Files

| File | Description |
|------|-------------|
| `AuthAndRoleAccessTest.php` | Login, registration, role access, middleware |
| `Phase2CoreManagementTest.php` | Shipment, carrier, location CRUD |
| `Phase3TrackingLifecycleTest.php` | Tracking event lifecycle and transitions |
| `Phase3To6WorkflowAndApiTest.php` | End-to-end workflow and API integration |
| `Phase4EtaDelayExceptionApiTest.php` | ETA, delay classification, exceptions |
| `Phase5MapGeocodeWeatherTest.php` | Map data, geocoding, weather integration |
| `Phase6AnalyticsFilterNotificationTest.php` | Analytics, filtering, notifications |
| `Phase6EnhancedNotificationsTest.php` | Notification deduplication, event keys |
| `Phase7SecurityAndReliabilityTest.php` | Security headers, RBAC, SQL injection prevention |
| `Phase71VerificationTest.php` | CSP, CSRF, XSS, IDOR verification |
| `Phase72PasswordChangeTest.php` | Self-service password change feature |

### Code Style Check

```bash
# Check only
vendor/bin/pint --test

# Fix automatically
vendor/bin/pint
```

### Dependency Audit

```bash
composer audit
npm audit --production
```

---

## 17. Security Implementation

| Security Control | Implementation |
|-----------------|----------------|
| Password Hashing | `bcrypt` with 12 rounds (`BCRYPT_ROUNDS=12`) |
| Password Policy | Minimum 8 characters, mixed case, digits, symbols |
| Session Security | Database-backed sessions, regeneration on login/password change |
| CSRF Protection | Laravel CSRF middleware on all web routes |
| XSS Prevention | Blade `{{ }}` escaping everywhere; no unescaped `{!! !!}` with user input |
| SQL Injection | Eloquent parameterized queries throughout |
| Mass Assignment | `$fillable` explicitly declared on all models |
| RBAC | `EnsureUserHasRole` middleware + Laravel Policies |
| Customer Isolation | Policy-scoped queries: `where('customer_id', auth()->id())` |
| Rate Limiting | Named limiters: `login`, `register`, `password.change`, API throttle |
| Security Headers | `SecurityHeaders` middleware: CSP, HSTS, X-Frame-Options, etc. |
| CSP | Per-request nonces for inline scripts; external sources allowlisted |
| Audit Logging | All sensitive operations recorded in `audit_logs` (no credentials stored) |
| Token Revocation | Sanctum tokens revoked on password change; current session preserved |
| Password Reset | SHA-256 hashed reset tokens, 60-minute expiry, single-use |
| Active Account Check | `EnsureUserIsActive` middleware blocks inactive accounts immediately |

---

## 18. Deployment Instructions

For comprehensive production deployment steps, see [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

### Quick Production Checklist

```bash
# 1. Set environment
#    APP_ENV=production, APP_DEBUG=false in .env

# 2. Install dependencies (no dev)
composer install --no-dev --optimize-autoloader

# 3. Build assets
npm run build

# 4. Run migrations
php artisan migrate --force

# 5. Create storage symlink
php artisan storage:link

# 6. Optimize Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Set file permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

> **Important:** Set `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and configure HTTPS before accepting real user data.

---

## 19. Known Limitations

1. **Email Delivery:** Default `MAIL_MAILER=log` writes emails to `storage/logs`. Configure SMTP for real password reset email delivery.
2. **Queue Worker:** No queue worker is configured by default; `QUEUE_CONNECTION=database` requires a running `php artisan queue:work` process for async jobs.
3. **Nominatim Rate Limit:** The Nominatim geocoding API has a strict 1 request/second limit. Bulk geocoding is not suitable with this configuration.
4. **No Mobile App:** CargoTrace is a web-only application. The REST API is available for future mobile client integration.
5. **No Real-Time WebSockets:** Notifications use 15-second polling instead of WebSocket push. Broadcasting requires a separate server (Pusher, Reverb, etc.).
6. **Single-Server Deployment:** No multi-server session sharing or Redis cluster configuration is included.
7. **No File Attachments:** Shipment and exception records do not support file or image uploads.
8. **OSM Tile Server:** Using the public OSM tile server in production at scale may violate OSM usage policy. A self-hosted tile server or commercial provider (e.g., Mapbox) is recommended for high traffic.

---

## 20. Future Improvements

1. **WebSocket notifications** using Laravel Reverb or Pusher for real-time push.
2. **Mobile application** (Flutter or React Native) using the existing Sanctum API.
3. **Email notifications** triggered by exception escalation and ETA breach events.
4. **PDF/Excel shipment reports** exportable from the dashboard.
5. **Bulk shipment import** via CSV upload.
6. **Two-Factor Authentication (2FA)** using TOTP (e.g., Google Authenticator).
7. **Redis caching** to replace database cache for improved performance.
8. **Multi-language support** (English + Bahasa Indonesia toggle).
9. **Document attachments** for shipment items and exceptions (e.g., BOL, invoice scans).
10. **Webhook integrations** to push tracking events to customer ERP systems.
11. **Self-hosted map tiles** for production compliance with OSM usage policy.
12. **Dedicated queue workers and scheduler** for background ETA recalculation.

---

## 21. Screenshots

> **Note:** Screenshots must be taken from the running application. Insert screenshots in the locations below after capturing them from the browser.

| View | Description | Location |
|------|-------------|----------|
| Login Page | Authentication form | `docs/screenshots/01_login.png` |
| Admin Dashboard | KPI cards and charts | `docs/screenshots/02_admin_dashboard.png` |
| Shipment List | Paginated shipment list with filters | `docs/screenshots/03_shipment_list.png` |
| Shipment Detail | Full shipment info with ETA | `docs/screenshots/04_shipment_detail.png` |
| Tracking Timeline | Chronological event list | `docs/screenshots/05_tracking_timeline.png` |
| Shipment Map | Leaflet map with markers | `docs/screenshots/06_shipment_map.png` |
| Weather Cards | Open-Meteo weather display | `docs/screenshots/07_weather_cards.png` |
| Notification Center | In-app notification list | `docs/screenshots/08_notifications.png` |
| Exception Detail | Exception management view | `docs/screenshots/09_exception_detail.png` |
| Change Password | Self-service password page | `docs/screenshots/10_change_password.png` |

---

## 22. Project Information and Authorship

| Item | Detail |
|------|--------|
| Project Name | CargoTrace |
| Project Type | University Final Project (UAS) |
| Framework | Laravel 13 (PHP 8.3) |
| Repository | GitHub (see remote URL in git config) |
| Language | Bahasa Indonesia (UI) / English (documentation) |
| Development Period | November–December 2026 |

---

## 23. Credits and Attribution

| Library / Service | License | Usage |
|-------------------|---------|-------|
| [Laravel](https://laravel.com) | MIT | Backend framework |
| [Laravel Sanctum](https://laravel.com/docs/sanctum) | MIT | API token authentication |
| [Tailwind CSS](https://tailwindcss.com) | MIT | UI styling |
| [Chart.js](https://www.chartjs.org) | MIT | Dashboard charts |
| [Leaflet.js](https://leafletjs.com) | BSD-2-Clause | Interactive maps |
| [OpenStreetMap](https://www.openstreetmap.org) | ODbL | Map tiles and geocoding |
| [Nominatim](https://nominatim.openstreetmap.org) | ODbL | Geocoding API |
| [Open-Meteo](https://open-meteo.com) | CC BY 4.0 | Weather API |
| [Vite](https://vitejs.dev) | MIT | Frontend asset bundler |
| [PHPUnit](https://phpunit.de) | BSD-3-Clause | Automated testing |
| [Laravel Pint](https://github.com/laravel/pint) | MIT | Code style enforcement |
