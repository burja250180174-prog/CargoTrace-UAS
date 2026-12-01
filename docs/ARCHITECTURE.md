# CargoTrace Architecture Overview

This document describes the implemented software architecture of **CargoTrace**, verified against the Laravel 13 source tree in `D:\Projects\CargoTrace`.

---

## 1. Architectural Pattern

CargoTrace implements an **MVC + Policy + Service Layer** architecture on top of Laravel 13 (PHP 8.3) and MySQL 8:

- **Thin Controllers** delegate validation to `FormRequest` classes, access control to Middleware/Policies/Gates, and multi-step transactional business operations to dedicated **Service** classes.
- **Role Isolation** restricts Customers to their own records (`customer_id`), Operators to operational shipment/tracking/exception workflows, and Administrators to full governance (user provisioning, carriers, locations, delay threshold settings, audit logs, shipment deletion).
- **Bahasa Indonesia Runtime Locale** is enforced globally via `App::setLocale('id')` and `Carbon::setLocale('id')` in `AppServiceProvider::boot()`, while codebase identifiers and technical docs remain in English.

---

## 2. Application Layers & Responsibilities

| Layer | Directory / Files | Responsibility |
|-------|-------------------|----------------|
| **Routing** | `routes/web.php`, `routes/api.php`, `bootstrap/app.php` | Defines 99 web, auth, dashboard, operational, and REST API routes; maps JSON exception envelopes for `api/*` |
| **Middleware** | `SecurityHeaders`, `EnsureUserIsActive`, `EnsureUserHasRole`, `RateLimiter` | Enforces security headers & per-request CSP nonces, active user checks, role checks (`role:*`), and throttling |
| **Form Requests** | `app/Http/Requests/*` | Pre-controller input normalization, validation rules, and resource authorization (`authorize()`) |
| **Policies & Gates** | `app/Policies/*`, `AppServiceProvider` | Object-level RBAC & customer IDOR protection across shipments, tracking events, exceptions, carriers, locations, users |
| **Controllers** | `app/Http/Controllers/*`, `Admin/*`, `Api/*`, `Auth/*` | Coordinates HTTP responses (Blade views, redirects, JSON resources) without housing heavy domain logic |
| **Services** | `app/Services/*` | Encapsulates atomic DB transactions (`DB::transaction`, `lockForUpdate`), ETA scoring, notifications, audit logs, GIS map prep, geocoding, weather |
| **API Resources** | `app/Http/Resources/*` | Shapes consistent JSON output for Sanctum API endpoints |
| **Support Helpers** | `SecurityHelper`, `CargoLabels` | Shared password complexity rules, LIKE wildcard sanitization, session/token revocation, Indonesian label mapping |
| **Models** | `app/Models/*` | Eloquent ORM models with explicit `#[Fillable]` / `#[Hidden]`, casts, lifecycle state constants, relationships |
| **Views & Assets** | `resources/views/*`, `resources/js/app.js`, `resources/css/app.css` | Dark-navy Blade UI components compiled with Vite 8 + Tailwind CSS v4 + Chart.js + Leaflet.js |

---

## 3. Authentication & Authorization Architecture

### Web Authentication (`web` session guard)
- Login/Registration (`LoginController`, `RegisterController`): normalized lowercase email, strong password validation on registration, session regeneration on login/logout, audit log recording (`LOGIN_FAILED`, `LOGIN_BLOCKED_INACTIVE`, `USER_UPDATED`, etc.).
- Password Recovery (`ForgotPasswordController`): rate-limited `POST /forgot-password` and `POST /reset-password` backed by `password_reset_tokens` (60-minute expiry), `SecurityHelper::passwordRule()`, `SecurityHelper::revokeAllAccess($user)`, and `PASSWORD_RESET` audit logging.
- Self-Service Password Change (`PasswordSettingsController`): shared route `GET/PUT /settings/password` available to all active authenticated roles (`admin`, `operator`, `customer`); validates current password (`current_password`), enforces difference and complexity (`UpdatePasswordRequest`), atomically updates password inside `DB::transaction`, calls `SecurityHelper::revokeTokensAndOtherSessions($user, $oldSessionId)`, writes `PASSWORD_CHANGED` audit log, and regenerates session ID + CSRF token while preserving the current browser login.

### API Authentication (`auth:sanctum`)
- Stateless bearer tokens issued via `POST /api/login` or `POST /api/register`, stored hashed in `personal_access_tokens`, expiring in `1440` minutes (`config/sanctum.php`).
- Middleware stack `['auth:sanctum', 'active', 'throttle:api-authenticated']` ensures deactivated users cannot call protected API endpoints.

### Security Headers & CSP (`SecurityHeaders`)
Appended globally in `bootstrap/app.php`:
- Security headers: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Cross-Origin-Opener-Policy: same-origin`, `X-Permitted-Cross-Domain-Policies: none`, `Strict-Transport-Security` (HTTPS only).
- Web CSP: generates per-request CSP nonce via `Vite::useCspNonce()` for `script-src 'self' 'nonce-{nonce}'`, `img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org`, `frame-ancestors 'none'`, `object-src 'none'`.
- API CSP: `default-src 'none'; frame-ancestors 'none'` + `Cache-Control: no-store, private`.

---

## 4. Core Business Services

- **`ShipmentService`:** Role-scoped filtering, sanitized `LIKE` search, sorting, pagination (`10`, `25`, `50`), transactional creation/updates of shipments + `shipment_items`, and automatic creation of the initial `CREATED` tracking event.
- **`ShipmentTrackingService`:** Forward-only status validation (`Shipment::ALLOWED_TRANSITIONS`), row locking via `lockForUpdate()`, chronological timestamp checks (`occurred_at >= latestEvent.occurred_at`), `actual_arrival` assignment upon `DELIVERED`, stakeholder notification dispatch, and `recordExceptionEvent()`.
- **`EtaService`:** Evaluates `estimated_arrival - expected_arrival` (`EARLY`, `ON_TIME`, `DELAYED`) using `SystemSetting` keys `delay_low_max_hours` (default `6`) and `delay_medium_max_hours` (default `24`) to classify `LOW`, `MEDIUM`, or `HIGH` severity.
- **`ExceptionService`:** Transactional creation and resolution (`OPEN`, `INVESTIGATING`, `RESOLVED`), automatic `EXCEPTION` timeline logging, stakeholder notifications, and `AuditLogService` entries.
- **`DashboardService`:** Role-scoped KPI aggregation, period presets (`all`, `today`, `7_days`, `30_days`, `this_month`, `last_month`, `custom`) in `Asia/Jakarta` timezone, versioned caching invalidated after DB commit in `AppServiceProvider`.
- **`AuditLogService`:** Writes append-only `audit_logs` records (`user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) without storing sensitive credentials.

---

## 5. External Service Integrations

- **`Concerns\ResolvesExternalHttp`:** Shared trait configuring HTTP timeouts (`connect_timeout = 3s`, `timeout = 8s`) and optional `EXTERNAL_API_CA_BUNDLE` certificate bundle support (`composer/ca-bundle`).
- **`GeocodingService`:** Server-side Nominatim search (`/search?format=json&addressdetails=1`) with custom `User-Agent`, 1-second pacing (`enforceNominatimRateLimit()`), and 30-minute result caching. Admin must explicitly confirm geocoded coordinates via `PATCH /locations/{location}/geocode-confirm`.
- **`WeatherService`:** Server-side Open-Meteo `/v1/forecast` client requesting current atmospheric metrics, caching fresh payloads for `15` minutes (`cargotrace.weather.fresh.v2.*`) and serving stale fallback cache on upstream failure. Weather telemetry is strictly informational and never alters ETA calculations.
- **`ShipmentMapService`:** Builds Leaflet marker points (`ORIGIN`, `TRACKING_POINT`, `EXCEPTION`, `CURRENT_LOCATION`, `DESTINATION`), route polyline coordinates, and weather context cards.

---

## 6. Notification Architecture

1. **Creation & Deduplication (`NotificationService`):** Operational events (status changes, deliveries, newly detected ETA delays, created/resolved exceptions) call `notifyShipmentStakeholders()`, targeting the owning Customer, active Administrators, and the shipment's creating Operator (or all active Operators if created by an Admin), excluding the acting user (`$excludeActorId`). `UNIQUE (user_id, event_key)` prevents duplicate alerts.
2. **Initial SSR Hydration:** `AppServiceProvider` attaches a View Composer to `components.navbar` injecting `$unreadCount` and the 8 most recent `AppNotification` items.
3. **Near-Real-Time Polling & Toast Stack (`resources/js/app.js`):** When logged in and the browser tab is visible, JS polls `GET /notifications/feed` every `15000 ms` (`throttle:60,1`), updates navbar badges and dropdown items, displays dismissible toast cards for newly arrived notifications, and optionally plays a Web Audio chime (strictly muted by default).
4. **Notification Center (`/notifications`):** Full paginated inbox with read/unread/type filters, today/yesterday/earlier date grouping in `Asia/Jakarta`, single/bulk mark-as-read, mark-as-unread, and read cleanup actions.

For end-to-end Mermaid diagrams, see [`SYSTEM_ARCHITECTURE.md`](SYSTEM_ARCHITECTURE.md).
