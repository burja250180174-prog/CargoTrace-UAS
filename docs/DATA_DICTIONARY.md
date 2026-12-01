# CargoTrace Data Dictionary

This document documents every actual database table in **CargoTrace**, derived strictly from the 18 migration files under `database/migrations/` and Eloquent models under `app/Models/`.

---

## Table Summary

| # | Table | Purpose | Model / Component |
|---|-------|---------|-------------------|
| 1 | `users` | Application user accounts (`admin`, `operator`, `customer`) | `App\Models\User` |
| 2 | `password_reset_tokens` | Password reset tokens (60-min expiration) | Laravel `PasswordBroker` |
| 3 | `sessions` | Server-side web sessions (`SESSION_DRIVER=database`) | Session Manager / `SecurityHelper` |
| 4 | `carriers` | Logistics carrier partner master data | `App\Models\Carrier` |
| 5 | `locations` | Ports, airports, and logistics hubs with coordinates | `App\Models\Location` |
| 6 | `shipments` | Core shipment records, schedule, and delay telemetry | `App\Models\Shipment` |
| 7 | `shipment_items` | Cargo line items belonging to each shipment | `App\Models\ShipmentItem` |
| 8 | `tracking_events` | Immutable chronological shipment movement timeline | `App\Models\TrackingEvent` |
| 9 | `shipment_exceptions` | Operational exceptions and resolution tracking | `App\Models\ShipmentException` |
| 10 | `notifications` | User-scoped alerts with `event_key` deduplication | `App\Models\AppNotification` |
| 11 | `audit_logs` | Append-only security & operational audit history | `App\Models\AuditLog` |
| 12 | `system_settings` | Admin-configurable operational parameters | `App\Models\SystemSetting` |
| 13 | `personal_access_tokens` | Laravel Sanctum API bearer tokens | Laravel Sanctum |
| 14 | `cache` | Database cache entries | Laravel Cache |
| 15 | `cache_locks` | Atomic cache locks (e.g., Nominatim rate-limit pacing) | Laravel Cache |
| 16 | `jobs` | Queued background jobs | Laravel Queue |
| 17 | `job_batches` | Batch job metadata | Laravel Queue |
| 18 | `failed_jobs` | Failed queue job records | Laravel Queue |

---

## 1. `users`

Migrations: `0001_01_01_000000_create_users_table.php`, `2026_11_27_000001_add_role_fields_to_users_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Unique user identifier |
| `name` | `varchar(255)` | No | — | — | Full display name |
| `email` | `varchar(255)` | No | — | Unique | Login email address (stored normalized lowercase) |
| `role` | `varchar(32)` | No | `'customer'` | Index (`users_role_index`) | `admin`, `operator`, or `customer` |
| `company_name` | `varchar(255)` | Yes | `NULL` | — | Optional company or organization name |
| `phone` | `varchar(40)` | Yes | `NULL` | — | Optional contact phone number |
| `is_active` | `boolean` / `tinyint(1)` | No | `1` | Index (`users_is_active_index`) | Active flag checked on every authenticated request |
| `email_verified_at` | `timestamp` | Yes | `NULL` | — | Verification timestamp |
| `password` | `varchar(255)` | No | — | Hidden on serialization | Bcrypt password hash |
| `remember_token` | `varchar(100)` | Yes | `NULL` | Hidden on serialization | Session remember-me token (rotated on password reset/change) |
| `created_at` | `timestamp` | Yes | `NULL` | — | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Record update timestamp |

---

## 2. `password_reset_tokens`

Migration: `0001_01_01_000000_create_users_table.php`

| Column | Type | Nullable | Default | Constraints | Description |
|--------|------|:--------:|---------|-------------|-------------|
| `email` | `varchar(255)` | No | — | Primary Key | User email address |
| `token` | `varchar(255)` | No | — | — | Hashed reset token (`expire=60`, `throttle=60` in `config/auth.php`) |
| `created_at` | `timestamp` | Yes | `NULL` | — | Issuance timestamp |

---

## 3. `sessions`

Migration: `0001_01_01_000000_create_users_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `varchar(255)` | No | — | Primary Key | Session identifier |
| `user_id` | `bigint unsigned` | Yes | `NULL` | Index (`sessions_user_id_index`) | Logical link to `users.id` (no DB FK declared in migration) |
| `ip_address` | `varchar(45)` | Yes | `NULL` | — | Client IPv4/IPv6 address |
| `user_agent` | `text` | Yes | `NULL` | — | HTTP User-Agent string |
| `payload` | `longtext` | No | — | — | JSON-serialized session payload (encrypted when `SESSION_ENCRYPT=true`) |
| `last_activity` | `int` | No | — | Index (`sessions_last_activity_index`) | Last activity Unix timestamp |

---

## 4. `carriers`

Migration: `2026_11_27_000002_create_carriers_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Carrier identifier |
| `carrier_name` | `varchar(150)` | No | — | Index | Carrier display name |
| `carrier_code` | `varchar(40)` | No | — | Unique | Uppercase carrier code (e.g., `MAEU`, `DHLGF`) |
| `contact_person` | `varchar(120)` | No | — | — | Primary operations contact |
| `email` | `varchar(255)` | No | — | — | Carrier contact email |
| `phone` | `varchar(40)` | No | — | — | Carrier contact phone |
| `address` | `text` | No | — | — | Office address |
| `description` | `text` | Yes | `NULL` | — | Optional notes |
| `is_active` | `boolean` / `tinyint(1)` | No | `1` | Index | Availability flag for new shipments |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 5. `locations`

Migration: `2026_11_27_000003_create_locations_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Location identifier |
| `location_name` | `varchar(150)` | No | — | Index | Port, airport, or hub name |
| `city` | `varchar(100)` | No | — | Index | City |
| `country` | `varchar(100)` | No | — | Index | Country |
| `address` | `text` | No | — | — | Full street/terminal address |
| `latitude` | `decimal(10,7)` | No | — | — | WGS-84 latitude (`-90` to `90`) |
| `longitude` | `decimal(10,7)` | No | — | — | WGS-84 longitude (`-180` to `180`) |
| `description` | `text` | Yes | `NULL` | — | Optional notes |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 6. `shipments`

Migrations: `2026_11_27_000004_create_shipments_table.php`, `2026_11_27_000006_add_eta_and_delay_columns_to_shipments_table.php`, `2026_11_27_000013_add_eta_audit_columns_to_shipments_table.php`, `2026_11_30_000014_enhance_notifications_and_analytics_indexes.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Shipment identifier |
| `shipment_number` | `varchar(50)` | No | — | Unique | Tracking number (e.g., `CT-2026-100001`) |
| `customer_id` | `bigint unsigned` | No | — | FK → `users.id` (`RESTRICT`) | Owning customer user ID |
| `carrier_id` | `bigint unsigned` | No | — | FK → `carriers.id` (`RESTRICT`) | Assigned carrier ID |
| `origin_location_id` | `bigint unsigned` | No | — | FK → `locations.id` (`RESTRICT`) | Origin port/hub ID |
| `destination_location_id` | `bigint unsigned` | No | — | FK → `locations.id` (`RESTRICT`) | Destination port/hub ID |
| `cargo_type` | `varchar(100)` | No | — | — | Cargo classification |
| `weight` | `decimal(12,2)` | No | — | — | Total weight (kg) |
| `volume` | `decimal(12,3)` | No | — | — | Total volume (m³) |
| `expected_departure` | `datetime` | No | — | Index | Planned departure timestamp |
| `expected_arrival` | `datetime` | No | — | Index | Baseline planned arrival timestamp |
| `estimated_arrival` | `datetime` | Yes | `NULL` | Index (`shipments_estimated_arrival_index`) | Revised ETA timestamp |
| `actual_arrival` | `datetime` | Yes | `NULL` | — | Recorded upon `DELIVERED` event |
| `eta_updated_at` | `timestamp` | Yes | `NULL` | — | Last ETA modification time |
| `eta_updated_by` | `bigint unsigned` | Yes | `NULL` | FK → `users.id` (`SET NULL`) | Operator/Admin who updated ETA |
| `current_status` | `varchar(32)` | No | `'CREATED'` | Index | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED` |
| `is_delayed` | `boolean` / `tinyint(1)` | No | `0` | Index | Delay flag (`true` when `estimated_arrival > expected_arrival`) |
| `delay_minutes` | `int unsigned` | No | `0` | — | Computed variance in minutes |
| `delay_severity` | `varchar(16)` | Yes | `NULL` | Index | `LOW`, `MEDIUM`, `HIGH`, or `NULL` |
| `delay_reason` | `text` | Yes | `NULL` | — | Delay justification |
| `notes` | `text` | Yes | `NULL` | — | Operational remarks |
| `created_by` | `bigint unsigned` | No | — | FK → `users.id` (`RESTRICT`) | Creator user ID |
| `created_at` | `timestamp` | Yes | `NULL` | Index (`shipments_created_at_index`) | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 7. `shipment_items`

Migration: `2026_11_27_000005_create_shipment_items_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Line item ID |
| `shipment_id` | `bigint unsigned` | No | — | FK → `shipments.id` (`CASCADE`) | Parent shipment |
| `item_name` | `varchar(150)` | No | — | Index | Item name |
| `description` | `text` | No | — | — | Item packaging/spec details |
| `quantity` | `int unsigned` | No | — | — | Quantity count |
| `unit` | `varchar(40)` | No | — | — | Unit (`Crates`, `Pallets`, `Cartons`, etc.) |
| `weight` | `decimal(12,2)` | Yes | `NULL` | — | Optional item weight |
| `volume` | `decimal(12,3)` | Yes | `NULL` | — | Optional item volume |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 8. `tracking_events`

Migrations: `2026_11_27_000007_create_tracking_events_table.php`, `2026_11_27_000012_align_tracking_events_for_phase3.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Event identifier |
| `shipment_id` | `bigint unsigned` | No | — | FK → `shipments.id` (`CASCADE`), Composite Index (`shipment_id`, `occurred_at`) | Related shipment |
| `status` | `varchar(32)` | No | `'CREATED'` | Index | Status associated with event |
| `event_category` | `varchar(16)` | No | `'NORMAL'` | Index | `NORMAL` or `EXCEPTION` |
| `event_type` | `varchar(40)` | No | — | Index | Event type constant (`TrackingEvent::EVENT_TYPES`) |
| `status_after_event` | `varchar(32)` | Yes | `NULL` | — | Synchronized status column from Phase 1/2 schema |
| `occurred_at` | `datetime` | No | — | Composite Index (`shipment_id`, `occurred_at`) | Chronological milestone time |
| `location_id` | `bigint unsigned` | Yes | `NULL` | FK → `locations.id` (`SET NULL`) | Optional linked hub |
| `location_name` | `varchar(150)` | Yes | `NULL` | — | Location text label |
| `latitude` | `decimal(10,7)` | Yes | `NULL` | — | Optional WGS-84 latitude |
| `longitude` | `decimal(10,7)` | Yes | `NULL` | — | Optional WGS-84 longitude |
| `description` | `text` | No | — | — | Milestone description |
| `is_exception` | `boolean` / `tinyint(1)` | No | `0` | Index | True when category is `EXCEPTION` |
| `created_by` | `bigint unsigned` | No | — | FK → `users.id` (`RESTRICT`) | Operator/Admin who logged event |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 9. `shipment_exceptions`

Migration: `2026_11_27_000008_create_shipment_exceptions_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Exception ID |
| `shipment_id` | `bigint unsigned` | No | — | FK → `shipments.id` (`CASCADE`), Composite Index (`shipment_id`, `status`) | Affected shipment |
| `exception_type` | `varchar(40)` | No | — | Index | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | `varchar(16)` | No | — | Index | `LOW`, `MEDIUM`, `HIGH` |
| `status` | `varchar(24)` | No | `'OPEN'` | Index | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `description` | `text` | No | — | — | Exception narrative |
| `detected_at` | `datetime` | No | — | — | Timestamp reported/detected |
| `resolved_at` | `datetime` | Yes | `NULL` | — | Timestamp resolved |
| `resolution_notes` | `text` | Yes | `NULL` | — | Resolution remarks |
| `reported_by` | `bigint unsigned` | No | — | FK → `users.id` (`RESTRICT`) | Reporter user ID |
| `resolved_by` | `bigint unsigned` | Yes | `NULL` | FK → `users.id` (`SET NULL`) | Resolver user ID |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 10. `notifications`

Migrations: `2026_11_27_000009_create_notifications_table.php`, `2026_11_30_000014_enhance_notifications_and_analytics_indexes.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Notification ID |
| `user_id` | `bigint unsigned` | No | — | FK → `users.id` (`CASCADE`) | Recipient user |
| `shipment_id` | `bigint unsigned` | Yes | `NULL` | FK → `shipments.id` (`CASCADE`) | Optional linked shipment |
| `exception_id` | `bigint unsigned` | Yes | `NULL` | FK → `shipment_exceptions.id` (`CASCADE`) | Optional linked exception |
| `type` | `varchar(50)` | No | — | Composite Index (`user_id`, `type`) | Notification type constant |
| `event_key` | `varchar(120)` | Yes | `NULL` | Unique (`user_id`, `event_key`) `notifications_user_event_unique` | Deterministic deduplication key |
| `title` | `varchar(150)` | No | — | — | Short heading |
| `message` | `text` | No | — | — | Notification body |
| `is_read` | `boolean` / `tinyint(1)` | No | `0` | Composite Index (`user_id`, `is_read`) | Read indicator |
| `read_at` | `timestamp` | Yes | `NULL` | — | Read timestamp |
| `created_at` | `timestamp` | Yes | `NULL` | Index (`created_at`), Composite Index (`user_id`, `created_at`) | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 11. `audit_logs`

Migration: `2026_11_27_000010_create_audit_logs_table.php` (`$timestamps = false` on `AuditLog` model)

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Log ID |
| `user_id` | `bigint unsigned` | Yes | `NULL` | FK → `users.id` (`SET NULL`) | Actor user ID (nullable) |
| `action` | `varchar(80)` | No | — | Index | Action constant (e.g., `PASSWORD_CHANGED`, `SHIPMENT_CREATED`) |
| `entity_type` | `varchar(80)` | No | — | Composite Index (`entity_type`, `entity_id`) | Target model/entity type |
| `entity_id` | `bigint unsigned` | Yes | `NULL` | Composite Index (`entity_type`, `entity_id`) | Target record ID |
| `description` | `text` | No | — | — | Sanitized event narrative |
| `ip_address` | `varchar(45)` | Yes | `NULL` | — | Request IP address |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | Index | Immutable event timestamp |

---

## 12. `system_settings`

Migration: `2026_11_27_000011_create_system_settings_table.php`

| Column | Type | Nullable | Default | Constraints | Description |
|--------|------|:--------:|---------|-------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Setting ID |
| `setting_key` | `varchar(80)` | No | — | Unique | Key name (active keys: `delay_low_max_hours`, `delay_medium_max_hours`) |
| `setting_value` | `varchar(255)` | No | — | — | String representation (`'6'`, `'24'` by default) |
| `description` | `varchar(255)` | Yes | `NULL` | — | Setting documentation |
| `created_at` | `timestamp` | Yes | `NULL` | — | Creation timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 13. `personal_access_tokens`

Migration: `2026_11_27_214012_create_personal_access_tokens_table.php`

| Column | Type | Nullable | Default | Constraints / Indexes | Description |
|--------|------|:--------:|---------|------------------------|-------------|
| `id` | `bigint unsigned` | No | auto | Primary Key | Token ID |
| `tokenable_type` | `varchar(255)` | No | — | Morph Index | Model class (`App\Models\User`) |
| `tokenable_id` | `bigint unsigned` | No | — | Morph Index | Owning user ID |
| `name` | `text` | No | — | — | Token label (`api-token`) |
| `token` | `varchar(64)` | No | — | Unique | SHA-256 token hash |
| `abilities` | `text` | Yes | `NULL` | — | JSON abilities array |
| `last_used_at` | `timestamp` | Yes | `NULL` | — | Last API usage time |
| `expires_at` | `timestamp` | Yes | `NULL` | Index | Expiry timestamp |
| `created_at` | `timestamp` | Yes | `NULL` | — | Issuance timestamp |
| `updated_at` | `timestamp` | Yes | `NULL` | — | Update timestamp |

---

## 14. Infrastructure Tables (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`)

- **`cache`** (`0001_01_01_000001`): `key` PK (`varchar`), `value` (`mediumtext`), `expiration` (`bigint`, index).
- **`cache_locks`** (`0001_01_01_000001`): `key` PK (`varchar`), `owner` (`varchar`), `expiration` (`bigint`, index).
- **`jobs`** (`0001_01_01_000002`): `id` PK, `queue` (index), `payload` (`longtext`), `attempts` (`smallint unsigned`), `reserved_at` (`int unsigned`, nullable), `available_at` (`int unsigned`), `created_at` (`int unsigned`).
- **`job_batches`** (`0001_01_01_000002`): `id` PK (`varchar`), `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids` (`longtext`), `options` (`mediumtext`, nullable), `cancelled_at` (`int`, nullable), `created_at` (`int`), `finished_at` (`int`, nullable).
- **`failed_jobs`** (`0001_01_01_000002`): `id` PK, `uuid` (unique), `connection` (`text`), `queue` (`text`), `payload` (`longtext`), `exception` (`longtext`), `failed_at` (`timestamp`), composite index `(connection, queue, failed_at)`.

---

## 15. Verified Enum Constants (`app/Models/*`)

- **`User::ROLES`:** `admin`, `operator`, `customer`
- **`Shipment::STATUSES`:** `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`
- **`Shipment::ALLOWED_TRANSITIONS`:**
  - `CREATED` → `[CREATED, BOOKED]`
  - `BOOKED` → `[BOOKED, PICKED_UP]`
  - `PICKED_UP` → `[PICKED_UP, IN_TRANSIT]`
  - `IN_TRANSIT` → `[IN_TRANSIT, DELIVERED]`
  - `DELIVERED` → `[]`
- **`EtaService` Delay Severity:** `LOW` (`0 < h <= delay_low_max_hours`), `MEDIUM` (`low < h <= delay_medium_max_hours`), `HIGH` (`> delay_medium_max_hours`)
- **`TrackingEvent::CATEGORIES`:** `NORMAL`, `EXCEPTION`
- **`TrackingEvent::EVENT_TYPES`:** `SHIPMENT_CREATED`, `CARRIER_BOOKED`, `CARGO_PICKED_UP`, `IN_TRANSIT_UPDATE`, `HUB_ARRIVAL`, `HUB_DEPARTURE`, `CUSTOMS_CLEARANCE`, `DELIVERED`, `EXCEPTION_REPORTED`
- **`ShipmentException::TYPES`:** `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`
- **`ShipmentException::SEVERITIES`:** `LOW`, `MEDIUM`, `HIGH`
- **`ShipmentException::STATUSES`:** `OPEN`, `INVESTIGATING`, `RESOLVED`
- **`AppNotification::TYPES`:** `STATUS_CHANGED`, `SHIPMENT_DELIVERED`, `SHIPMENT_DELAYED`, `EXCEPTION_CREATED`, `EXCEPTION_RESOLVED`
