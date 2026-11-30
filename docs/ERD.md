# CargoTrace Entity Relationship Diagram (ERD)

Generated from actual database migrations in `database/migrations/`.

---

## Full ERD — All Tables and Relationships

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar role
        varchar company_name
        varchar phone
        tinyint is_active
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }

    SESSIONS {
        varchar id PK
        bigint user_id FK
        varchar ip_address
        text user_agent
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
        text description
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    LOCATIONS {
        bigint id PK
        varchar location_name
        varchar city
        varchar country
        text address
        decimal latitude
        decimal longitude
        text description
        timestamp created_at
        timestamp updated_at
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
        datetime estimated_arrival
        datetime actual_arrival
        varchar current_status
        tinyint is_delayed
        int delay_minutes
        varchar delay_severity
        text delay_reason
        timestamp eta_updated_at
        bigint eta_updated_by FK
        text notes
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        varchar item_name
        text description
        int quantity
        varchar unit
        decimal weight
        decimal volume
        timestamp created_at
        timestamp updated_at
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        varchar status
        varchar event_category
        varchar event_type
        varchar status_after_event
        datetime occurred_at
        bigint location_id FK
        varchar location_name
        decimal latitude
        decimal longitude
        text description
        tinyint is_exception
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        varchar exception_type
        varchar severity
        varchar status
        text description
        datetime detected_at
        datetime resolved_at
        text resolution_notes
        bigint reported_by FK
        bigint resolved_by FK
        timestamp created_at
        timestamp updated_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        bigint exception_id FK
        varchar type
        varchar event_key
        varchar title
        text message
        tinyint is_read
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar entity_type
        bigint entity_id
        text description
        varchar ip_address
        timestamp created_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        varchar setting_key UK
        varchar setting_value
        varchar description
        timestamp created_at
        timestamp updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        text name
        varchar token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ SESSIONS : "has sessions"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "has tokens"
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    USERS ||--o{ SHIPMENTS : "creates (created_by)"
    USERS ||--o{ SHIPMENTS : "updates ETA (eta_updated_by)"
    CARRIERS ||--o{ SHIPMENTS : "carries (carrier_id)"
    LOCATIONS ||--o{ SHIPMENTS : "origin (origin_location_id)"
    LOCATIONS ||--o{ SHIPMENTS : "destination (destination_location_id)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "has items"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "has events"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "has exceptions"
    SHIPMENTS ||--o{ NOTIFICATIONS : "generates notifications"
    LOCATIONS ||--o{ TRACKING_EVENTS : "optional location (location_id)"
    USERS ||--o{ TRACKING_EVENTS : "logs (created_by)"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reports (reported_by)"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "resolves (resolved_by)"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENT_EXCEPTIONS ||--o{ NOTIFICATIONS : "triggers (exception_id)"
    USERS ||--o{ AUDIT_LOGS : "performs"
```

---

## Simplified Core Relationship Diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar email UK
        varchar role
        tinyint is_active
    }
    CARRIERS {
        bigint id PK
        varchar carrier_code UK
        tinyint is_active
    }
    LOCATIONS {
        bigint id PK
        varchar location_name
        decimal latitude
        decimal longitude
    }
    SHIPMENTS {
        bigint id PK
        varchar shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        varchar current_status
        tinyint is_delayed
        varchar delay_severity
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        varchar item_name
        int quantity
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        varchar event_type
        varchar status
        datetime occurred_at
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        varchar exception_type
        varchar severity
        varchar status
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        varchar type
        varchar event_key
        tinyint is_read
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar entity_type
    }

    USERS ||--o{ SHIPMENTS : "customer_id"
    CARRIERS ||--o{ SHIPMENTS : "carrier_id"
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SHIPMENTS ||--o{ NOTIFICATIONS : "generates"
    USERS ||--o{ AUDIT_LOGS : "creates"
```

---

## Table Relationship Notes

| Relationship | Cardinality | On Delete |
|-------------|-------------|-----------|
| users → sessions | 1:N | CASCADE |
| users → personal_access_tokens | 1:N | CASCADE |
| users → shipments (customer) | 1:N | RESTRICT |
| users → shipments (created_by) | 1:N | RESTRICT |
| users → shipments (eta_updated_by) | 1:N | SET NULL |
| carriers → shipments | 1:N | RESTRICT |
| locations → shipments (origin) | 1:N | RESTRICT |
| locations → shipments (destination) | 1:N | RESTRICT |
| shipments → shipment_items | 1:N | CASCADE |
| shipments → tracking_events | 1:N | CASCADE |
| locations → tracking_events | 1:N (optional) | SET NULL |
| users → tracking_events (created_by) | 1:N | RESTRICT |
| shipments → shipment_exceptions | 1:N | CASCADE |
| users → shipment_exceptions (reported_by) | 1:N | RESTRICT |
| users → shipment_exceptions (resolved_by) | 1:N | SET NULL |
| users → notifications | 1:N | CASCADE |
| shipments → notifications | 1:N | CASCADE |
| shipment_exceptions → notifications | 1:N | CASCADE |
| users → audit_logs | 1:N | SET NULL |
