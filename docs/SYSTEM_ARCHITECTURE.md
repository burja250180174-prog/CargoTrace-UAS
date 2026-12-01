# CargoTrace System Architecture Diagrams

All diagrams below reflect the verified components in `routes/`, `app/Http/`, `app/Policies/`, `app/Services/`, `app/Models/`, and `resources/`.

---

## 1. End-to-End Application Architecture

```mermaid
flowchart TB
    subgraph Actors["Authenticated Actors"]
        Admin["Administrator"]
        Operator["Logistics Operator"]
        Customer["Customer"]
        ApiClient["REST API Client / Postman"]
    end

    subgraph Frontend["Presentation Layer"]
        Blade["Blade Templates + Tailwind CSS v4 (Vite 8)"]
        Leaflet["Leaflet.js 1.9 + Chart.js 4.6"]
        Poller["Notification Poller (15s feed + toast stack)"]
    end

    subgraph Edge["Routing & Security Middleware"]
        SecurityMW["SecurityHeaders (CSP Nonce + Headers)"]
        WebRoutes["routes/web.php (Session + CSRF)"]
        ApiRoutes["routes/api.php (Sanctum + throttle:api-authenticated)"]
        GuardMW["auth + active (EnsureUserIsActive) + role (EnsureUserHasRole)"]
    end

    subgraph Controllers["Controllers, Requests & Policies"]
        WebCtrl["Web, Auth, Dashboard & Admin Controllers + FormRequests"]
        ApiCtrl["API Controllers + JsonResources"]
        Policies["Laravel Policies (Shipment, TrackingEvent, Exception, Carrier, Location, User)"]
    end

    subgraph Services["Service Layer (app/Services)"]
        ShipmentSvc["ShipmentService"]
        TrackingSvc["ShipmentTrackingService"]
        EtaSvc["EtaService"]
        ExcSvc["ExceptionService"]
        NotifSvc["NotificationService"]
        DashSvc["DashboardService"]
        AuditSvc["AuditLogService"]
        MapSvc["ShipmentMapService"]
        GeoSvc["GeocodingService"]
        WeatherSvc["WeatherService"]
    end

    subgraph Persistence["Database & Cache (MySQL 8)"]
        Models["Eloquent ORM Models"]
        DB[("cargotrace Database")]
    end

    subgraph External["External APIs & Mail"]
        OSM["OpenStreetMap Tile Server"]
        Nominatim["Nominatim Geocoding API"]
        OpenMeteo["Open-Meteo Forecast API"]
        Mailer["Laravel Mailer (log / SMTP)"]
    end

    Admin --> Blade
    Operator --> Blade
    Customer --> Blade
    Blade --> Leaflet
    Blade --> Poller
    Blade --> SecurityMW
    ApiClient --> SecurityMW

    SecurityMW --> WebRoutes
    SecurityMW --> ApiRoutes
    WebRoutes --> GuardMW
    ApiRoutes --> GuardMW

    GuardMW --> WebCtrl
    GuardMW --> ApiCtrl
    WebCtrl --> Policies
    ApiCtrl --> Policies

    WebCtrl --> Services
    ApiCtrl --> Services

    ShipmentSvc --> TrackingSvc
    TrackingSvc --> NotifSvc
    EtaSvc --> NotifSvc
    ExcSvc --> TrackingSvc
    ExcSvc --> NotifSvc
    ShipmentSvc --> AuditSvc
    TrackingSvc --> AuditSvc
    EtaSvc --> AuditSvc
    ExcSvc --> AuditSvc

    Services --> Models
    Models --> DB

    GeoSvc -->|"HTTP GET + 1s rate limit"| Nominatim
    WeatherSvc -->|"HTTP GET + 15m cache"| OpenMeteo
    Leaflet -->|"HTTPS tiles"| OSM
    WebCtrl -->|"ForgotPasswordController"| Mailer
```

---

## 2. Authentication, Password Reset & Self-Service Password Change

```mermaid
flowchart LR
    subgraph AuthWeb["Web Session Auth & RBAC"]
        WebLogin["POST /login (5/min email+IP, 25/min IP)"] --> SessionStore["Database Session + Regenerate ID"]
        SessionStore --> ActiveMW["EnsureUserIsActive"]
        ActiveMW --> RoleMW["EnsureUserHasRole"]
    end

    subgraph AuthApi["REST API (Sanctum)"]
        ApiLogin["POST /api/login / POST /api/register"] --> TokenTable["personal_access_tokens (SHA-256, 1440m TTL)"]
        TokenTable --> SanctumMW["auth:sanctum + active"]
    end

    subgraph ForgotFlow["Forgot Password Workflow"]
        ForgotReq["POST /forgot-password (throttle:password-reset)"] --> Broker["Password Broker -> password_reset_tokens (60m)"]
        Broker --> EmailOut["Reset Email Link"]
        EmailOut --> ResetPost["POST /reset-password"]
        ResetPost --> RevokeReset["Hash Password + SecurityHelper::revokeAllAccess() + AuditLog"]
    end

    subgraph ChangeFlow["Self-Service Password Change (/settings/password)"]
        EditPwd["GET /settings/password (all roles)"] --> PutPwd["PUT /settings/password (throttle:password-change)"]
        PutPwd --> ValidatePwd["UpdatePasswordRequest (current_password + difference + SecurityHelper::passwordRule)"]
        ValidatePwd --> TxPwd["DB::transaction: update hash + revokeTokensAndOtherSessions + AuditLog"]
        TxPwd --> RotateSess["Regenerate Session ID & CSRF Token (current session stays signed in)"]
    end
```

---

## 3. Shipment Tracking State Machine & Exception Flow

```mermaid
stateDiagram-v2
    [*] --> CREATED : ShipmentService::create (initial CREATED event)
    CREATED --> BOOKED : TrackingEvent (BOOKED)
    BOOKED --> PICKED_UP : TrackingEvent (PICKED_UP)
    PICKED_UP --> IN_TRANSIT : TrackingEvent (IN_TRANSIT)
    IN_TRANSIT --> DELIVERED : TrackingEvent (DELIVERED + actual_arrival)
    DELIVERED --> [*] : Terminal state (further transitions blocked)
```

- **Same-state tracking logs** (`CREATED -> CREATED`, `IN_TRANSIT -> IN_TRANSIT`, etc.) are allowed for hub scans (`HUB_ARRIVAL`, `HUB_DEPARTURE`, `CUSTOMS_CLEARANCE`) until `DELIVERED`.
- **Exception events** (`event_category = EXCEPTION`) are recorded on the timeline alongside `shipment_exceptions` (`OPEN -> INVESTIGATING -> RESOLVED`) without forcing a shipment status change.

---

## 4. GIS Map, Geocoding & Weather Flow

```mermaid
sequenceDiagram
    actor User as Admin / Operator / Customer
    participant Web as Laravel ShipmentMapController / Api MapController
    participant MapSvc as ShipmentMapService
    participant GeoSvc as GeocodingService
    participant WeatherSvc as WeatherService
    participant Cache as Cache / Cache Locks
    participant Ext as Nominatim / Open-Meteo

    User->>Web: GET /shipments/{id} or /shipments/{id}/map
    Web->>MapSvc: buildMapData(shipment)
    Web->>MapSvc: resolveShipmentWeatherContexts(shipment, weatherService)
    MapSvc->>WeatherSvc: getWeather(lat, lng)
    WeatherSvc->>Cache: Check cargotrace.weather.fresh.v2.*
    alt Cache Miss
        WeatherSvc->>Ext: GET https://api.open-meteo.com/v1/forecast
        Ext-->>WeatherSvc: Current weather JSON
        WeatherSvc->>Cache: Store fresh (15m) & stale fallback
    end
    Web-->>User: Render Leaflet map + OSM tiles + Weather cards

    Note over User,Ext: Admin/Operator Location Geocoding
    User->>Web: POST /geocode/lookup (query)
    Web->>GeoSvc: search(query)
    GeoSvc->>Cache: Enforce 1 req/sec rate limit & 30m cache
    GeoSvc->>Ext: GET https://nominatim.openstreetmap.org/search
    Ext-->>GeoSvc: Candidate coordinates
    GeoSvc-->>User: Return candidates for explicit Admin confirmation
```
