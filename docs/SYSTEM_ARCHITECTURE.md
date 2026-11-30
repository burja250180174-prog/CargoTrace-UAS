# CargoTrace System Architecture

This document describes the actual implemented architecture of the CargoTrace application based on code inspection of the Laravel source.

---

## 1. High-Level System Architecture

```mermaid
flowchart TD
    subgraph Clients["Client Layer"]
        Browser["Web Browser\n(Blade + Tailwind + Leaflet + Chart.js)"]
        ApiClient["REST API Client\n(Postman / Mobile App)"]
    end

    subgraph External["External Services"]
        OSM["OpenStreetMap\nTile Server"]
        Nominatim["Nominatim\nGeocoding API"]
        OpenMeteo["Open-Meteo\nWeather API"]
        SMTP["SMTP Mail Server\n(Password Reset)"]
    end

    subgraph App["Laravel Application (PHP 8.3)"]
        WebRoutes["routes/web.php\n(Session + CSRF)"]
        ApiRoutes["routes/api.php\n(Sanctum Bearer Token)"]

        subgraph Middleware["Middleware Stack"]
            AuthMW["auth\n(EnsureUserIsActive)"]
            RoleMW["EnsureUserHasRole\n(admin/operator/customer)"]
            SecurityMW["SecurityHeaders\n(CSP + HSTS + X-Frame)"]
            ThrottleMW["RateLimiter\n(login/register/api/password.change)"]
        end

        subgraph Controllers["Controllers"]
            WebCtrl["Web Controllers\n+ Form Requests"]
            ApiCtrl["API Controllers\n+ API Resources"]
        end

        subgraph Policies["Authorization"]
            Pol["Laravel Policies\n(RBAC + IDOR Protection)"]
        end

        subgraph Services["Service Layer"]
            ShipSvc["ShipmentService"]
            TrackSvc["ShipmentTrackingService"]
            EtaSvc["EtaService"]
            ExcSvc["ExceptionService"]
            NotifSvc["NotificationService"]
            AuditSvc["AuditLogService"]
            MapSvc["ShipmentMapService"]
            GeoSvc["GeocodingService"]
            WeatherSvc["WeatherService"]
            ExtApiSvc["ExternalApiService"]
        end

        subgraph Models["Eloquent ORM Models"]
            UserM["User"]
            ShipM["Shipment"]
            TrackM["TrackingEvent"]
            CarrierM["Carrier"]
            LocM["Location"]
            ExcM["ShipmentException"]
            NotifM["AppNotification"]
            AuditM["AuditLog"]
            SettingM["SystemSetting"]
        end
    end

    subgraph DB["MySQL 8 Database"]
        DBTables["users · carriers · locations\nshipments · shipment_items\ntracking_events · shipment_exceptions\nnotifications · audit_logs\nsystem_settings · sessions\npersonal_access_tokens · cache · jobs"]
    end

    Browser -->|HTTPS Session Cookie| WebRoutes
    ApiClient -->|HTTPS Bearer Token| ApiRoutes

    WebRoutes --> SecurityMW
    ApiRoutes --> SecurityMW
    SecurityMW --> AuthMW
    AuthMW --> RoleMW
    AuthMW --> ThrottleMW
    RoleMW --> WebCtrl
    ThrottleMW --> ApiCtrl

    WebCtrl --> Pol
    ApiCtrl --> Pol
    Pol --> Services

    Services --> Models
    Models --> DB

    ExtApiSvc -->|HTTP Client| Nominatim
    ExtApiSvc -->|HTTP Client| OpenMeteo
    WebCtrl -->|Blade + Vite| Browser
    Browser -->|Tile Requests| OSM
    App -->|SMTP| SMTP
```

---

## 2. Authentication & Authorization Flow

```mermaid
flowchart LR
    subgraph WebAuth["Web Authentication"]
        Login["POST /login"] --> Session["Laravel Session\n(database driver)"]
        Session --> AuthMW2["auth middleware"]
        AuthMW2 --> Active["EnsureUserIsActive"]
        Active --> Role["EnsureUserHasRole\n(admin/operator/customer)"]
        Role --> Policy["Laravel Policy\n(RBAC + IDOR)"]
    end

    subgraph ApiAuth["API Authentication"]
        ApiLogin["POST /api/login"] --> Token["Sanctum Bearer Token\n(personal_access_tokens)"]
        Token --> SanctumMW["auth:sanctum middleware"]
        SanctumMW --> ActiveApi["EnsureUserIsActive"]
        ActiveApi --> PolicyApi["Laravel Policy"]
    end

    subgraph ForgotPwd["Password Reset Flow"]
        ForgotReq["POST /forgot-password\n(email input)"] --> HashToken["Generate SHA-256 token\nStore in password_reset_tokens"]
        HashToken --> SendEmail["Send reset link via Mail"]
        SendEmail --> ResetForm["GET /reset-password/{token}"]
        ResetForm --> ResetSubmit["POST /reset-password\n(token + new password)"]
        ResetSubmit --> RevokeAll["Revoke all sessions\nRevoke all Sanctum tokens\nUpdate password hash"]
    end

    subgraph ChangePwd["Self-Service Password Change"]
        PwdPage["GET /settings/password"] --> PwdForm["PUT /settings/password\n(current + new password)"]
        PwdForm --> Verify["Hash::check current password"]
        Verify --> UpdatePwd["Update password hash\nin DB transaction"]
        UpdatePwd --> RevokeOthers["Revoke other sessions\n(preserve current)\nRevoke other tokens"]
        RevokeOthers --> Regen["session()->regenerate()"]
        Regen --> AuditLog["Write audit_log:\nPASSWORD_CHANGED"]
    end
```

---

## 3. Shipment Lifecycle State Machine

```mermaid
stateDiagram-v2
    [*] --> CREATED : Shipment registered
    CREATED --> BOOKED : Carrier confirmed
    BOOKED --> PICKED_UP : Cargo collected
    PICKED_UP --> IN_TRANSIT : Ship departed
    IN_TRANSIT --> DELIVERED : Cargo delivered
    DELIVERED --> [*]

    note right of IN_TRANSIT : TrackingEvent logged\nat each hub/checkpoint
    note right of DELIVERED : actual_arrival recorded\nETA recalculated
```

---

## 4. ETA and Delay Classification Flow

```mermaid
flowchart TD
    UpdateETA["PATCH /api/shipments/{id}/eta\n(new estimated_arrival)"] --> Compare["Compare estimated_arrival\nvs expected_arrival"]
    Compare --> CalcMins["delay_minutes =\nestimated - expected"]
    CalcMins --> Threshold{{"SystemSetting\nthresholds"}}
    Threshold -->|"< low_threshold\n(default: 60 min)"| NoDelay["is_delayed = false\ndelay_severity = NULL"]
    Threshold -->|"≥ low_threshold\n< medium"| Low["delay_severity = LOW"]
    Threshold -->|"≥ medium_threshold\n< high"| Medium["delay_severity = MEDIUM"]
    Threshold -->|"≥ high_threshold\n(default: 480 min)"| High["delay_severity = HIGH"]
    Low --> SaveShipment["Update shipments table"]
    Medium --> SaveShipment
    High --> SaveShipment
    NoDelay --> SaveShipment
    SaveShipment --> NotifSvc2["NotificationService\n→ create delay notification"]
    SaveShipment --> AuditSvc2["AuditLogService\n→ record ETA_UPDATED"]
```

---

## 5. Notification Architecture

```mermaid
flowchart TD
    subgraph Triggers["Notification Triggers"]
        ShipCreated["Shipment Created"]
        StatusChange["Status Changed"]
        DelayDetected["Delay Detected"]
        ExcCreated["Exception Created"]
        ExcResolved["Exception Resolved"]
    end

    subgraph NotifService["NotificationService"]
        EventKey["Generate event_key\n(deduplication)"]
        DBWrite["Write to notifications table\n(UNIQUE: user_id + event_key)"]
    end

    subgraph Delivery["Frontend Delivery"]
        Polling["15-second AJAX polling\nGET /notifications/feed"]
        Dropdown["Navbar dropdown\n(unread count badge)"]
        Toast["Toast notification stack"]
        Center["Notification Center\n/notifications"]
    end

    Triggers --> EventKey
    EventKey --> DBWrite
    DBWrite --> Polling
    Polling --> Dropdown
    Polling --> Toast
    Dropdown --> Center
```

---

## 6. GIS Map and External API Integration

```mermaid
flowchart LR
    subgraph MapFlow["Map Flow"]
        ShipmentMap["GET /api/shipments/{id}/map"] --> MapSvc2["ShipmentMapService\nResolves coordinates\nfor origin, destination,\nand tracking checkpoints"]
        MapSvc2 --> LeafletJS["Leaflet.js\nin Browser"]
        LeafletJS -->|Tile requests| OSMTiles["OpenStreetMap\nTile Server"]
    end

    subgraph GeoFlow["Geocoding Flow"]
        LocCreate["Create/Edit Location\n(no coordinates)"] --> GeoLookup["GET /api/locations/geocode?q=..."]
        GeoLookup --> GeoSvc2["GeocodingService\nHTTP → Nominatim API"]
        GeoSvc2 --> Results["Return coordinate suggestions"]
        Results --> ConfirmUI["User confirms coordinates\nPATCH /locations/{id}/geocode-confirm"]
    end

    subgraph WeatherFlow["Weather Flow"]
        MapPage["Shipment Map Page"] --> WeatherReq["GET /api/weather?lat=...&lon=..."]
        WeatherReq --> WeatherSvc2["WeatherService\nCheck cache (15 min)"]
        WeatherSvc2 -->|Cache miss| OpenMeteoApi["Open-Meteo API\nhttps://api.open-meteo.com"]
        WeatherSvc2 -->|Cache hit| CachedData["Return cached data"]
        OpenMeteoApi --> ParseWeather["Parse temperature,\nwind_speed, weather_code"]
        ParseWeather --> WeatherCards["Render weather cards\nin Blade view"]
    end
```

---

## 7. Application Layer Responsibilities

| Layer | Components | Responsibility |
|-------|-----------|----------------|
| **Routing** | `routes/web.php`, `routes/api.php` | URL registration, middleware assignment |
| **Middleware** | `EnsureUserHasRole`, `EnsureUserIsActive`, `SecurityHeaders`, `throttle:*` | Authentication gate, role enforcement, security headers, rate limiting |
| **Form Requests** | `app/Http/Requests/**` | Input validation, authorization check before controller |
| **Controllers** | `app/Http/Controllers/**` | Request handling, response formatting, delegation to services |
| **API Resources** | `app/Http/Resources/**` | JSON transformation, field filtering for API consumers |
| **Policies** | `app/Policies/**` | Fine-grained RBAC and customer IDOR protection |
| **Service Layer** | `app/Services/**` | Business logic, DB transactions, external API calls, audit logging |
| **Models** | `app/Models/**` | Eloquent ORM, relationships, `$fillable` protection |
| **Support** | `SecurityHelper`, `CargoLabels` | Shared utilities: password rules, label mapping |
| **Views** | `resources/views/**` | Blade templates with Tailwind CSS, CSP nonces, Leaflet.js, Chart.js |

---

## 8. Security Architecture Summary

```mermaid
flowchart TD
    Request["Incoming HTTP Request"] --> HTTPS["HTTPS / TLS\nTerminated at Nginx"]
    HTTPS --> CSPNonce["SecurityHeaders Middleware\nInjects CSP nonce per request"]
    CSPNonce --> CSRF{"State-changing\nrequest?"}
    CSRF -->|Yes - web| CSRFToken["CSRF Token Verification\n(VerifyCsrfToken middleware)"]
    CSRF -->|Yes - API| BearerToken["Sanctum Bearer Token\nVerification"]
    CSRF -->|No - GET| Continue

    CSRFToken --> RateLimit["RateLimiter\n(login: 5/min, api: 60/min)"]
    BearerToken --> RateLimit
    Continue --> RateLimit

    RateLimit --> ActiveCheck["EnsureUserIsActive\n(blocks inactive accounts)"]
    ActiveCheck --> RoleCheck["EnsureUserHasRole\n(admin/operator/customer)"]
    RoleCheck --> PolicyCheck["Laravel Policy\n(IDOR + resource authorization)"]
    PolicyCheck --> FormValidation["Form Request Validation\n(sanitize + validate inputs)"]
    FormValidation --> Controller["Controller\n→ Parameterized Queries (Eloquent)"]
    Controller --> AuditWrite["AuditLogService\n(no credentials stored)"]
    Controller --> BladeOutput["Blade {{ }} escaping\n(XSS prevention)"]
```
