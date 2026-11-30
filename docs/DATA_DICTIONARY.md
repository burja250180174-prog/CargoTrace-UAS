# CargoTrace Data Dictionary

This document describes every database table in the CargoTrace schema, derived from the actual Laravel migrations in `database/migrations/`.

---

## Table of Contents

1. [users](#1-users)
2. [password_reset_tokens](#2-password_reset_tokens)
3. [sessions](#3-sessions)
4. [carriers](#4-carriers)
5. [locations](#5-locations)
6. [shipments](#6-shipments)
7. [shipment_items](#7-shipment_items)
8. [tracking_events](#8-tracking_events)
9. [shipment_exceptions](#9-shipment_exceptions)
10. [notifications](#10-notifications)
11. [audit_logs](#11-audit_logs)
12. [system_settings](#12-system_settings)
13. [personal_access_tokens](#13-personal_access_tokens)
14. [cache](#14-cache)
15. [jobs](#15-jobs)
16. [Relationship Summary](#16-relationship-summary)
17. [Enum Reference Values](#17-enum-reference-values)

---

## 1. users

Stores all application user accounts including Administrators, Logistics Operators, and Customers.

| Column | Type | Nullable | Default | Unique | Index | Description |
|--------|------|:--------:|---------|:------:|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | PK | Surrogate primary key |
| `name` | `varchar(255)` | No | — | No | No | Full display name |
| `email` | `varchar(255)` | No | — | ✅ | ✅ | Login email, globally unique |
| `role` | `varchar(32)` | No | `customer` | No | ✅ | Access role: `admin`, `operator`, `customer` |
| `company_name` | `varchar(255)` | Yes | NULL | No | No | Employer or company name |
| `phone` | `varchar(40)` | Yes | NULL | No | No | Contact phone number |
| `is_active` | `tinyint(1)` | No | `1` | No | ✅ | Account active flag; inactive blocks login |
| `email_verified_at` | `timestamp` | Yes | NULL | No | No | Email verification timestamp |
| `password` | `varchar(255)` | No | — | No | No | Bcrypt-hashed password (12 rounds) |
| `remember_token` | `varchar(100)` | Yes | NULL | No | No | "Remember me" cookie token |
| `created_at` | `timestamp` | Yes | NULL | No | No | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | No | Last update timestamp |

**Relationships:**
- Has many `shipments` (as customer, as creator).
- Has many `tracking_events` (as creator).
- Has many `shipment_exceptions` (as reporter, as resolver).
- Has many `notifications`.
- Has many `audit_logs`.
- Has many `personal_access_tokens` (Sanctum).
- Has many `sessions`.

---

## 2. password_reset_tokens

Stores one-time tokens for the Forgot Password / Reset Password workflow.

| Column | Type | Nullable | Default | Unique | Description |
|--------|------|:--------:|---------|:------:|-------------|
| `email` | `varchar(255)` | No | — | PK | Email address (primary key) |
| `token` | `varchar(255)` | No | — | No | SHA-256 hashed reset token |
| `created_at` | `timestamp` | Yes | NULL | No | Token creation time; expired after 60 minutes |

**Notes:**
- One token per email address (previous tokens are overwritten on new request).
- The raw token is sent in the reset email; only the hash is stored.
- Tokens older than 60 minutes are considered invalid.

---

## 3. sessions

Database-backed session storage for web authentication.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `varchar(255)` | No | — | PK | Session ID (primary key) |
| `user_id` | `bigint unsigned` | Yes | NULL | ✅ | FK → `users.id` (nullable for guest sessions) |
| `ip_address` | `varchar(45)` | Yes | NULL | No | Client IP address (supports IPv6) |
| `user_agent` | `text` | Yes | NULL | No | Client browser/UA string |
| `payload` | `longtext` | No | — | No | Encrypted session payload |
| `last_activity` | `int` | No | — | ✅ | Unix timestamp of last activity |

**Notes:**
- Session revocation on password change deletes all sessions for the user (excluding current).
- Session garbage collection is handled by Laravel's session manager.

---

## 4. carriers

Master data for freight carrier partners.

| Column | Type | Nullable | Default | Unique | Index | Description |
|--------|------|:--------:|---------|:------:|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | PK | Surrogate primary key |
| `carrier_name` | `varchar(150)` | No | — | No | ✅ | Full carrier company name |
| `carrier_code` | `varchar(40)` | No | — | ✅ | ✅ | Short carrier code (unique) |
| `contact_person` | `varchar(120)` | No | — | No | No | Primary contact name |
| `email` | `varchar(255)` | No | — | No | No | Contact email address |
| `phone` | `varchar(40)` | No | — | No | No | Contact phone number |
| `address` | `text` | No | — | No | No | Carrier office address |
| `description` | `text` | Yes | NULL | No | No | Optional description |
| `is_active` | `tinyint(1)` | No | `1` | No | ✅ | Active flag |
| `created_at` | `timestamp` | Yes | NULL | No | No | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | No | Update timestamp |

**Relationships:**
- Has many `shipments` (via `carrier_id`).

---

## 5. locations

Master data for port, hub, and warehouse locations with geographic coordinates.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `location_name` | `varchar(150)` | No | — | ✅ | Descriptive location name |
| `city` | `varchar(100)` | No | — | ✅ | City name |
| `country` | `varchar(100)` | No | — | ✅ | Country name |
| `address` | `text` | No | — | No | Full postal address |
| `latitude` | `decimal(10,7)` | No | — | No | WGS-84 latitude |
| `longitude` | `decimal(10,7)` | No | — | No | WGS-84 longitude |
| `description` | `text` | Yes | NULL | No | Optional description |
| `created_at` | `timestamp` | Yes | NULL | No | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | Update timestamp |

**Relationships:**
- Has many `shipments` as `origin_location`.
- Has many `shipments` as `destination_location`.
- Has many `tracking_events` (via `location_id`, optional FK).

---

## 6. shipments

Core entity representing a freight shipment from origin to destination.

| Column | Type | Nullable | Default | Unique | Index | Description |
|--------|------|:--------:|---------|:------:|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | PK | Surrogate primary key |
| `shipment_number` | `varchar(50)` | No | — | ✅ | Human-readable shipment reference |
| `customer_id` | `bigint unsigned` | No | — | No | FK | FK → `users.id` (shipment owner) |
| `carrier_id` | `bigint unsigned` | No | — | No | FK | FK → `carriers.id` |
| `origin_location_id` | `bigint unsigned` | No | — | No | FK | FK → `locations.id` (origin port) |
| `destination_location_id` | `bigint unsigned` | No | — | No | FK | FK → `locations.id` (destination port) |
| `cargo_type` | `varchar(100)` | No | — | No | No | Description of cargo type |
| `weight` | `decimal(12,2)` | No | — | No | No | Total weight in kg |
| `volume` | `decimal(12,3)` | No | — | No | No | Total volume in m³ |
| `expected_departure` | `datetime` | No | — | No | ✅ | Planned departure date/time |
| `expected_arrival` | `datetime` | No | — | No | ✅ | Originally planned arrival date/time |
| `estimated_arrival` | `datetime` | Yes | NULL | No | ✅ | Revised estimated arrival (after ETA update) |
| `actual_arrival` | `datetime` | Yes | NULL | No | No | Actual delivery timestamp |
| `current_status` | `varchar(32)` | No | `CREATED` | No | ✅ | Lifecycle status (see enum values) |
| `is_delayed` | `tinyint(1)` | No | `0` | No | ✅ | Whether shipment is currently delayed |
| `delay_minutes` | `int unsigned` | No | `0` | No | No | Total delay in minutes |
| `delay_severity` | `varchar(16)` | Yes | NULL | No | ✅ | Delay classification: `LOW`, `MEDIUM`, `HIGH` |
| `delay_reason` | `text` | Yes | NULL | No | No | Human-readable delay explanation |
| `eta_updated_at` | `timestamp` | Yes | NULL | No | No | Timestamp of last ETA update |
| `eta_updated_by` | `bigint unsigned` | Yes | NULL | No | FK | FK → `users.id` (who set the ETA) |
| `notes` | `text` | Yes | NULL | No | No | General operational notes |
| `created_by` | `bigint unsigned` | No | — | No | FK | FK → `users.id` (creator) |
| `created_at` | `timestamp` | Yes | NULL | No | ✅ | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | No | Update timestamp |

**Relationships:**
- Belongs to `users` (customer), `users` (created_by), `users` (eta_updated_by).
- Belongs to `carriers`, `locations` (origin), `locations` (destination).
- Has many `shipment_items`.
- Has many `tracking_events`.
- Has many `shipment_exceptions`.
- Has many `notifications`.

**Foreign key constraints:**
- `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `created_by`: `RESTRICT ON DELETE`
- `eta_updated_by`: `SET NULL ON DELETE`

---

## 7. shipment_items

Individual cargo line items within a shipment manifest.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `shipment_id` | `bigint unsigned` | No | — | FK | FK → `shipments.id` (cascade delete) |
| `item_name` | `varchar(150)` | No | — | ✅ | Item description name |
| `description` | `text` | No | — | No | Detailed item description |
| `quantity` | `int unsigned` | No | — | No | Number of units |
| `unit` | `varchar(40)` | No | — | No | Unit of measure (e.g., `carton`, `pallet`) |
| `weight` | `decimal(12,2)` | Yes | NULL | No | Item weight in kg |
| `volume` | `decimal(12,3)` | Yes | NULL | No | Item volume in m³ |
| `created_at` | `timestamp` | Yes | NULL | No | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | Update timestamp |

**Foreign key constraints:**
- `shipment_id`: `CASCADE ON DELETE`

---

## 8. tracking_events

Chronological, append-only log of shipment movement milestones.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `shipment_id` | `bigint unsigned` | No | — | FK+✅ | FK → `shipments.id` (cascade delete) |
| `status` | `varchar(32)` | No | `CREATED` | ✅ | Shipment status after this event |
| `event_category` | `varchar(16)` | No | `NORMAL` | ✅ | `NORMAL` or `EXCEPTION` |
| `event_type` | `varchar(40)` | No | — | ✅ | Specific event type (e.g., `DEPARTURE`, `ARRIVAL_AT_HUB`) |
| `status_after_event` | `varchar(32)` | Yes | NULL | No | Alias for status (legacy column, same value) |
| `occurred_at` | `datetime` | No | — | ✅(composite) | When the event actually occurred |
| `location_id` | `bigint unsigned` | Yes | NULL | FK | FK → `locations.id` (optional master location) |
| `location_name` | `varchar(150)` | Yes | NULL | No | Free-text location name (may differ from master) |
| `latitude` | `decimal(10,7)` | Yes | NULL | No | WGS-84 latitude at time of event |
| `longitude` | `decimal(10,7)` | Yes | NULL | No | WGS-84 longitude at time of event |
| `description` | `text` | No | — | No | Human-readable event description |
| `is_exception` | `tinyint(1)` | No | `0` | ✅ | Whether this event flags an exception |
| `created_by` | `bigint unsigned` | No | — | FK | FK → `users.id` (who logged it) |
| `created_at` | `timestamp` | Yes | NULL | No | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | Record update timestamp |

**Composite index:** `(shipment_id, occurred_at)`

**Foreign key constraints:**
- `shipment_id`: `CASCADE ON DELETE`
- `location_id`: `SET NULL ON DELETE`
- `created_by`: `RESTRICT ON DELETE`

---

## 9. shipment_exceptions

Records of operational exceptions (delays, holds, damage) linked to shipments.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `shipment_id` | `bigint unsigned` | No | — | FK+✅ | FK → `shipments.id` (cascade delete) |
| `exception_type` | `varchar(40)` | No | — | ✅ | Category: `CUSTOMS_HOLD`, `DAMAGE`, etc. |
| `severity` | `varchar(16)` | No | — | ✅ | `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` |
| `status` | `varchar(24)` | No | `OPEN` | ✅ | Lifecycle: `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `description` | `text` | No | — | No | Detailed exception description |
| `detected_at` | `datetime` | No | — | No | When the exception was first detected |
| `resolved_at` | `datetime` | Yes | NULL | No | When the exception was resolved |
| `resolution_notes` | `text` | Yes | NULL | No | Resolution description and actions taken |
| `reported_by` | `bigint unsigned` | No | — | FK | FK → `users.id` (reporter) |
| `resolved_by` | `bigint unsigned` | Yes | NULL | FK | FK → `users.id` (resolver) |
| `created_at` | `timestamp` | Yes | NULL | No | Record creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | Record update timestamp |

**Composite index:** `(shipment_id, status)`

**Foreign key constraints:**
- `shipment_id`: `CASCADE ON DELETE`
- `reported_by`: `RESTRICT ON DELETE`
- `resolved_by`: `SET NULL ON DELETE`

---

## 10. notifications

In-app notifications with event-key deduplication.

| Column | Type | Nullable | Default | Unique | Index | Description |
|--------|------|:--------:|---------|:------:|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | PK | Surrogate primary key |
| `user_id` | `bigint unsigned` | No | — | No | FK+✅(composite) | FK → `users.id` (recipient) |
| `shipment_id` | `bigint unsigned` | Yes | NULL | No | FK | FK → `shipments.id` (nullable) |
| `exception_id` | `bigint unsigned` | Yes | NULL | No | FK | FK → `shipment_exceptions.id` (nullable) |
| `type` | `varchar(50)` | No | — | No | ✅(composite) | Notification type category |
| `event_key` | `varchar(120)` | Yes | NULL | ✅(composite with user_id) | No | Deduplication key (user_id + event_key must be unique) |
| `title` | `varchar(150)` | No | — | No | No | Short notification title |
| `message` | `text` | No | — | No | No | Full notification message body |
| `is_read` | `tinyint(1)` | No | `0` | No | ✅(composite with user_id) | Read status flag |
| `read_at` | `timestamp` | Yes | NULL | No | No | When the notification was read |
| `created_at` | `timestamp` | Yes | NULL | No | ✅(composite with user_id) | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | No | Update timestamp |

**Unique constraint:** `(user_id, event_key)` — prevents duplicate notifications for the same event.

**Composite indexes:**
- `(user_id, is_read)` — unread count queries.
- `(user_id, type)` — type-filtered queries.
- `(user_id, created_at)` — chronological feed.

**Foreign key constraints:**
- `user_id`: `CASCADE ON DELETE`
- `shipment_id`: `CASCADE ON DELETE`
- `exception_id`: `CASCADE ON DELETE`

---

## 11. audit_logs

Immutable audit trail for all sensitive application actions.

| Column | Type | Nullable | Default | Index | Description |
|--------|------|:--------:|---------|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `user_id` | `bigint unsigned` | Yes | NULL | FK | FK → `users.id` (nullable for system actions) |
| `action` | `varchar(80)` | No | — | ✅ | Action type (e.g., `LOGIN`, `PASSWORD_CHANGED`, `SHIPMENT_CREATED`) |
| `entity_type` | `varchar(80)` | No | — | ✅(composite) | Model class name (e.g., `Shipment`) |
| `entity_id` | `bigint unsigned` | Yes | NULL | ✅(composite) | ID of the affected record |
| `description` | `text` | No | — | No | Human-readable description; no credentials stored |
| `ip_address` | `varchar(45)` | Yes | NULL | No | Client IP address (supports IPv6) |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | ✅ | Immutable creation timestamp |

**Note:** `audit_logs` has no `updated_at` column — records are immutable.

**Foreign key constraints:**
- `user_id`: `SET NULL ON DELETE`

---

## 12. system_settings

Configurable application parameters managed by Administrators.

| Column | Type | Nullable | Default | Unique | Description |
|--------|------|:--------:|---------|:------:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | Surrogate primary key |
| `setting_key` | `varchar(80)` | No | — | ✅ | Unique setting key (e.g., `delay_threshold_low_minutes`) |
| `setting_value` | `varchar(255)` | No | — | No | String value of the setting |
| `description` | `varchar(255)` | Yes | NULL | No | Human-readable description |
| `created_at` | `timestamp` | Yes | NULL | No | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | Update timestamp |

**Known setting keys:**

| Key | Default Value | Description |
|-----|--------------|-------------|
| `delay_threshold_low_minutes` | `60` | Minutes of delay to classify as LOW |
| `delay_threshold_medium_minutes` | `240` | Minutes of delay to classify as MEDIUM |
| `delay_threshold_high_minutes` | `480` | Minutes of delay to classify as HIGH |

---

## 13. personal_access_tokens

Laravel Sanctum API token storage.

| Column | Type | Nullable | Default | Unique | Index | Description |
|--------|------|:--------:|---------|:------:|:-----:|-------------|
| `id` | `bigint unsigned` | No | auto | PK | PK | Surrogate primary key |
| `tokenable_type` | `varchar(255)` | No | — | No | Morph type (always `App\Models\User`) |
| `tokenable_id` | `bigint unsigned` | No | — | No | ✅ (morph) | User ID |
| `name` | `text` | No | — | No | No | Token name / device name |
| `token` | `varchar(64)` | No | — | ✅ | No | SHA-256 hashed token value |
| `abilities` | `text` | Yes | NULL | No | No | JSON array of token abilities |
| `last_used_at` | `timestamp` | Yes | NULL | No | No | Last usage timestamp |
| `expires_at` | `timestamp` | Yes | NULL | No | ✅ | Token expiry timestamp |
| `created_at` | `timestamp` | Yes | NULL | No | No | Creation timestamp |
| `updated_at` | `timestamp` | Yes | NULL | No | No | Update timestamp |

---

## 14. cache

Laravel database cache store.

| Column | Type | Description |
|--------|------|-------------|
| `key` | `varchar(255)` PK | Cache key |
| `value` | `mediumtext` | Serialized cached value |
| `expiration` | `int` | Unix expiry timestamp |

---

## 15. jobs

Laravel database queue jobs table.

| Column | Type | Description |
|--------|------|-------------|
| `id` | `bigint unsigned` PK | Job ID |
| `queue` | `varchar(255)` | Queue name |
| `payload` | `longtext` | Serialized job payload |
| `attempts` | `tinyint unsigned` | Number of attempts |
| `reserved_at` | `int unsigned` | Reserved timestamp |
| `available_at` | `int unsigned` | Available from timestamp |
| `created_at` | `int unsigned` | Creation timestamp |

---

## 16. Relationship Summary

```
users ──< shipments (as customer_id)
users ──< shipments (as created_by)
users ──< shipments (as eta_updated_by)
users ──< tracking_events (as created_by)
users ──< shipment_exceptions (as reported_by)
users ──< shipment_exceptions (as resolved_by)
users ──< notifications
users ──< audit_logs
users ──< personal_access_tokens
users ──< sessions

carriers ──< shipments
locations ──< shipments (as origin_location_id)
locations ──< shipments (as destination_location_id)
locations ──< tracking_events (as location_id, optional)

shipments ──< shipment_items
shipments ──< tracking_events
shipments ──< shipment_exceptions
shipments ──< notifications

shipment_exceptions ──< notifications (as exception_id)
```

---

## 17. Enum Reference Values

### users.role
| Value | Description |
|-------|-------------|
| `admin` | Full platform administrator |
| `operator` | Logistics operations staff |
| `customer` | Shipment owner / client |

### shipments.current_status
| Value | Description |
|-------|-------------|
| `CREATED` | Shipment registered, not yet booked |
| `BOOKED` | Carrier assigned and confirmed |
| `PICKED_UP` | Cargo collected from origin |
| `IN_TRANSIT` | In transit to destination |
| `DELIVERED` | Successfully delivered |

### shipments.delay_severity
| Value | Description |
|-------|-------------|
| `NULL` | No delay detected |
| `LOW` | Delay < threshold_medium (default: < 240 min) |
| `MEDIUM` | Delay < threshold_high (default: < 480 min) |
| `HIGH` | Delay ≥ threshold_high (default: ≥ 480 min) |

### shipment_exceptions.exception_type
`CUSTOMS_HOLD`, `DAMAGE`, `LOST`, `DELAY`, `WRONG_ADDRESS`, `PORT_CONGESTION`, `DOCUMENTATION_ERROR`, `WEATHER_DELAY`, `OTHER`

### shipment_exceptions.severity
`LOW`, `MEDIUM`, `HIGH`, `CRITICAL`

### shipment_exceptions.status
| Value | Description |
|-------|-------------|
| `OPEN` | Newly reported exception |
| `INVESTIGATING` | Under active investigation |
| `RESOLVED` | Exception closed with resolution |

### tracking_events.event_category
`NORMAL`, `EXCEPTION`

### tracking_events.status / status_after_event
Same values as `shipments.current_status`.
