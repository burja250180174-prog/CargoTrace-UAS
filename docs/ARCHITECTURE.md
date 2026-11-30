# CargoTrace System Architecture

**Version:** Phase 7.2  
**Framework:** Laravel 13 (PHP 8.3)  
**Database:** MySQL 8  
**Frontend:** Blade + Tailwind CSS + Leaflet.js + Chart.js

For detailed diagrams and flow charts, see [`SYSTEM_ARCHITECTURE.md`](SYSTEM_ARCHITECTURE.md).

---

## 1. Overall Architecture

CargoTrace follows the **MVC + Service Layer** pattern:

```
Client (Browser / API Client)
    ↓ HTTPS
Nginx (TLS termination, proxy)
    ↓
PHP-FPM (Laravel Application)
    ↓
Routes → Middleware → Form Requests → Controllers → Policies → Services → Models
    ↓
MySQL 8 Database
    ↓
External APIs (Nominatim, Open-Meteo)
```

---

## 2. Application Layers

### Routing (`routes/`)
- `routes/web.php` — Session-authenticated web routes with CSRF protection.
- `routes/api.php` — Sanctum-authenticated REST API routes.

### Middleware (`app/Http/Middleware/`)
| Middleware | Purpose |
|-----------|---------|
| `EnsureUserIsActive` | Rejects login for `is_active = false` accounts |
| `EnsureUserHasRole` | Enforces `admin`, `operator`, or `customer` role gate |
| `SecurityHeaders` | Injects CSP nonce, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy |

### Form Requests (`app/Http/Requests/`)
Input validation and coarse-grained authorization before the controller receives the request.

### Controllers (`app/Http/Controllers/`)
- `Admin/` — Admin-only: users, audit logs, system settings.
- `Api/` — REST API endpoints returning JSON resources.
- `Auth/` — Login, register, forgot password, password change.
- `Customer/` — Customer dashboard.
- `Operator/` — Operator dashboard.
- Root level: Shipments, Carriers, Locations, TrackingEvents, Exceptions, Notifications, Weather, Geocode, Maps, Analytics.

### Policies (`app/Policies/`)
Fine-grained RBAC and customer data isolation (IDOR prevention):
- `ShipmentPolicy` — Customers may only view their own shipments.
- `TrackingEventPolicy` — Only Admin/Operator create events.
- `ShipmentExceptionPolicy` — Only Admin/Operator create/update exceptions.
- `CarrierPolicy`, `LocationPolicy`, `UserPolicy`.

### Service Layer (`app/Services/`)
| Service | Responsibility |
|---------|---------------|
| `ShipmentService` | Create/update shipments, lifecycle transitions |
| `ShipmentTrackingService` | Add tracking events with chronological validation |
| `EtaService` | Calculate delay minutes, classify severity against SystemSettings thresholds |
| `ExceptionService` | Create and resolve shipment exceptions |
| `NotificationService` | Deduplication via `event_key`, write `AppNotification` records |
| `AuditLogService` | Write immutable audit records (no credentials stored) |
| `ShipmentMapService` | Assemble origin/destination/checkpoint coordinates for Leaflet |
| `GeocodingService` | Forward geocoding via Nominatim (HTTP client with User-Agent) |
| `WeatherService` | Fetch weather from Open-Meteo with 15-minute cache |
| `ExternalApiService` | Shared HTTP client configuration, timeout, CA bundle, error handling |

### Models (`app/Models/`)
Eloquent ORM with explicit `$fillable`, defined relationships, and no mass-assignment vulnerabilities.

### Support (`app/Support/`)
- `SecurityHelper` — `passwordRule()` (strength policy), `revokeAllAccess()` (session + token revocation).
- `CargoLabels` — Human-readable label mapping for status codes and event types.

---

## 3. Authentication and Authorization

### Web (Session)
- POST `/login` → `LoginController` → creates PHP session in `sessions` table.
- Middleware chain: `auth` → `EnsureUserIsActive` → `EnsureUserHasRole`.
- CSRF token verified on every POST/PUT/PATCH/DELETE.

### API (Sanctum)
- POST `/api/login` → returns opaque token stored (hashed) in `personal_access_tokens`.
- Bearer token verified by `auth:sanctum` middleware on every API request.
- Token expiry: 1440 minutes (configurable via `SANCTUM_TOKEN_EXPIRATION`).

### Password Reset
- POST `/forgot-password` → generates token, hashes it, emails raw token link.
- GET `/reset-password/{token}` → validates token, presents form.
- POST `/reset-password` → verifies hash, updates password, revokes all sessions and tokens.

### Self-Service Password Change
- GET/PUT `/settings/password` → requires current-password verification.
- Revokes all other sessions and tokens on success; preserves current session.
- Rate limited: 5 attempts per minute per user.

---

## 4. Business Services

### Delay Classification Logic
```
delay_minutes = estimated_arrival - expected_arrival (in minutes)
if delay_minutes < 0:                     → is_delayed=false, severity=NULL
if delay_minutes < LOW_THRESHOLD:         → is_delayed=false, severity=NULL
if LOW_THRESHOLD ≤ delay_minutes < MED:  → is_delayed=true, severity=LOW
if MED_THRESHOLD ≤ delay_minutes < HIGH: → is_delayed=true, severity=MEDIUM
if delay_minutes ≥ HIGH_THRESHOLD:       → is_delayed=true, severity=HIGH
```
Thresholds are read from `system_settings` table (configurable by Admin).

### Shipment Lifecycle Validation
Tracking events may only transition the shipment status **forward**:
`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`
Reverse transitions are rejected with a 422 validation error.

### Notification Deduplication
Each notification has an `event_key` (e.g., `shipment.42.status.IN_TRANSIT`). The `UNIQUE(user_id, event_key)` constraint prevents duplicate notifications for the same event.

---

## 5. External Service Integrations

| Service | Protocol | Auth | Cache | Fallback |
|---------|---------|------|-------|---------|
| OpenStreetMap Tiles | HTTPS | None | Browser cache | Show static placeholder |
| Nominatim Geocoding | HTTPS GET | None (User-Agent required) | No server cache | Return empty results |
| Open-Meteo Weather | HTTPS GET | None | 15-min database cache | Show "unavailable" message |
| SMTP Mail | SMTP | Credentials | No | Log to `laravel.log` |

---

## 6. Notification Architecture

The in-app notification system uses database polling (not WebSockets):

1. **Write path:** `NotificationService::create()` inserts into `notifications` table with `event_key` deduplication.
2. **Read path:** JavaScript polls `GET /notifications/feed` every 15 seconds.
3. **Delivery:** Navbar dropdown badge + toast stack on new notifications.
4. **Management:** Notification Center (`/notifications`) — mark read/unread, delete.

---

## 7. Frontend Architecture

| Component | Technology |
|-----------|-----------|
| Template engine | Laravel Blade |
| CSS framework | Tailwind CSS v3 |
| Asset bundler | Vite 6 |
| Map rendering | Leaflet.js v1.9 + OpenStreetMap tiles |
| Charts | Chart.js v4 |
| Notifications | Vanilla JS polling (15-second interval) |
| Form validation | Server-side (Form Requests) + inline Blade error display |
| CSP | Per-request `nonce-{random}` injected by `SecurityHeaders` middleware |

---

## 8. Database Schema Overview

| Table | Description |
|-------|-------------|
| `users` | All roles: admin, operator, customer |
| `password_reset_tokens` | Forgot Password tokens (SHA-256 hashed) |
| `sessions` | Web session storage (database driver) |
| `carriers` | Freight carrier master data |
| `locations` | Port/hub/warehouse master data with coordinates |
| `shipments` | Core shipment records with ETA and delay fields |
| `shipment_items` | Cargo line items within a shipment |
| `tracking_events` | Chronological, append-only movement log |
| `shipment_exceptions` | Operational exception records |
| `notifications` | In-app notifications with event_key deduplication |
| `audit_logs` | Immutable security and operation audit trail |
| `system_settings` | Admin-configurable application parameters |
| `personal_access_tokens` | Sanctum API token storage |
| `cache` | Laravel database cache store |
| `jobs` | Laravel queue job storage |

For the full ERD, see [`ERD.md`](ERD.md).  
For the full Data Dictionary, see [`DATA_DICTIONARY.md`](DATA_DICTIONARY.md).
