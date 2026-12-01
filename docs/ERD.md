# CargoTrace Entity Relationship Diagram (ERD)

Generated strictly from all migrations in `database/migrations/` and Eloquent relationships in `app/Models/`.

---

## Complete Database ERD

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer_id (RESTRICT)"
    USERS ||--o{ SHIPMENTS : "created_by (RESTRICT)"
    USERS ||--o{ SHIPMENTS : "eta_updated_by (SET NULL)"
    CARRIERS ||--o{ SHIPMENTS : "carrier_id (RESTRICT)"
    LOCATIONS ||--o{ SHIPMENTS : "origin_location_id (RESTRICT)"
    LOCATIONS ||--o{ SHIPMENTS : "destination_location_id (RESTRICT)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "shipment_id (CASCADE)"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "shipment_id (CASCADE)"
    LOCATIONS ||--o{ TRACKING_EVENTS : "location_id (SET NULL)"
    USERS ||--o{ TRACKING_EVENTS : "created_by (RESTRICT)"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "shipment_id (CASCADE)"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by (RESTRICT)"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "resolved_by (SET NULL)"
    USERS ||--o{ NOTIFICATIONS : "user_id (CASCADE)"
    SHIPMENTS ||--o{ NOTIFICATIONS : "shipment_id (CASCADE)"
    SHIPMENT_EXCEPTIONS ||--o{ NOTIFICATIONS : "exception_id (CASCADE)"
    USERS ||--o{ AUDIT_LOGS : "user_id (SET NULL)"
    USERS ||--o{ SESSIONS : "user_id (logical)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokenable_id (morph)"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar role
        varchar company_name "nullable"
        varchar phone "nullable"
        boolean is_active
        timestamp email_verified_at "nullable"
        varchar password
        varchar remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at "nullable"
    }

    SESSIONS {
        varchar id PK
        bigint user_id "nullable, indexed"
        varchar ip_address "nullable"
        text user_agent "nullable"
        longtext payload
        int last_activity
    }

    CARRIERS {
        bigint id PK
        varchar carrier_name
        varchar carrier_code UK
        varchar contact_person
        varchar email
        varchar phone
        text address
        text description "nullable"
        boolean is_active
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    LOCATIONS {
        bigint id PK
        varchar location_name
        varchar city
        varchar country
        text address
        decimal latitude
        decimal longitude
        text description "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    SHIPMENTS {
        bigint id PK
        varchar shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        varchar cargo_type
        decimal weight
        decimal volume
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival "nullable"
        datetime actual_arrival "nullable"
        timestamp eta_updated_at "nullable"
        bigint eta_updated_by FK "nullable"
        varchar current_status
        boolean is_delayed
        int delay_minutes
        varchar delay_severity "nullable"
        text delay_reason "nullable"
        text notes "nullable"
        bigint created_by FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        varchar item_name
        text description
        int quantity
        varchar unit
        decimal weight "nullable"
        decimal volume "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        varchar status
        varchar event_category
        varchar event_type
        varchar status_after_event "nullable"
        datetime occurred_at
        bigint location_id FK "nullable"
        varchar location_name "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        text description
        boolean is_exception
        bigint created_by FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        varchar exception_type
        varchar severity
        varchar status
        text description
        datetime detected_at
        datetime resolved_at "nullable"
        text resolution_notes "nullable"
        bigint reported_by FK
        bigint resolved_by FK "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK "nullable"
        bigint exception_id FK "nullable"
        varchar type
        varchar event_key "UK with user_id, nullable"
        varchar title
        text message
        boolean is_read
        timestamp read_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        varchar action
        varchar entity_type
        bigint entity_id "nullable"
        text description
        varchar ip_address "nullable"
        timestamp created_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        varchar setting_key UK
        varchar setting_value
        varchar description "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        text name
        varchar token UK
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    CACHE {
        varchar key PK
        mediumtext value
        bigint expiration
    }

    CACHE_LOCKS {
        varchar key PK
        varchar owner
        bigint expiration
    }

    JOBS {
        bigint id PK
        varchar queue
        longtext payload
        smallint attempts
        int reserved_at "nullable"
        int available_at
        int created_at
    }

    JOB_BATCHES {
        varchar id PK
        varchar name
        int total_jobs
        int pending_jobs
        int failed_jobs
        longtext failed_job_ids
        mediumtext options "nullable"
        int cancelled_at "nullable"
        int created_at
        int finished_at "nullable"
    }

    FAILED_JOBS {
        bigint id PK
        varchar uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        timestamp failed_at
    }
```

---

## Foreign Key Constraints & Delete Semantics

| Foreign Key | References | On Delete |
|-------------|------------|-----------|
| `shipments.customer_id` | `users.id` | `RESTRICT` |
| `shipments.created_by` | `users.id` | `RESTRICT` |
| `shipments.eta_updated_by` | `users.id` | `SET NULL` |
| `shipments.carrier_id` | `carriers.id` | `RESTRICT` |
| `shipments.origin_location_id` | `locations.id` | `RESTRICT` |
| `shipments.destination_location_id` | `locations.id` | `RESTRICT` |
| `shipment_items.shipment_id` | `shipments.id` | `CASCADE` |
| `tracking_events.shipment_id` | `shipments.id` | `CASCADE` |
| `tracking_events.location_id` | `locations.id` | `SET NULL` |
| `tracking_events.created_by` | `users.id` | `RESTRICT` |
| `shipment_exceptions.shipment_id` | `shipments.id` | `CASCADE` |
| `shipment_exceptions.reported_by` | `users.id` | `RESTRICT` |
| `shipment_exceptions.resolved_by` | `users.id` | `SET NULL` |
| `notifications.user_id` | `users.id` | `CASCADE` |
| `notifications.shipment_id` | `shipments.id` | `CASCADE` |
| `notifications.exception_id` | `shipment_exceptions.id` | `CASCADE` |
| `audit_logs.user_id` | `users.id` | `SET NULL` |
