# CargoTrace REST API Documentation

**Base URL:** `http://127.0.0.1:8000/api`  
**Authentication:** Laravel Sanctum (`Authorization: Bearer <token>`)  
**Required Headers:** `Accept: application/json`, `Content-Type: application/json` (for request bodies)

All endpoints are registered in `routes/api.php` and handled with standardized JSON exception formatting configured in `bootstrap/app.php`.

---

## 1. Response Envelope & Status Codes

All CargoTrace API responses follow a consistent JSON envelope:

```json
{
  "success": true,
  "message": "Descriptive message.",
  "data": {}
}
```

Error responses use `"success": false`:

| HTTP Status | Condition | Example Payload |
|-------------|-----------|-----------------|
| `200 OK` | Successful read, update, logout, or delete | `{ "success": true, "message": "...", "data": ... }` |
| `201 Created` | Resource or account created | `{ "success": true, "message": "...", "data": ... }` |
| `401 Unauthorized` | Missing/invalid/expired Sanctum token or invalid login credentials | `{ "success": false, "message": "Authentication required." }` |
| `403 Forbidden` | Deactivated user or policy authorization failure (e.g., IDOR / wrong role) | `{ "success": false, "message": "You do not have permission to perform this action." }` |
| `404 Not Found` | Target route model not found | `{ "success": false, "message": "Resource not found." }` |
| `422 Unprocessable Entity` | Input validation or domain state-machine error | `{ "success": false, "message": "Validation failed.", "errors": { ... } }` |
| `429 Too Many Requests` | Rate limit exceeded (`Retry-After` header returned) | `{ "success": false, "message": "API rate limit exceeded. Please slow down." }` |
| `503 Service Unavailable` | External weather provider error when no stale fallback exists | `{ "success": false, "message": "...", "data": ... }` |

---

## 2. Authentication Endpoints

### `GET /api/health`
Public health check endpoint.
- **Auth Required:** No
- **Response (`200 OK`):**
```json
{
  "success": true,
  "service": "CargoTrace",
  "status": "operational",
  "timestamp": "2026-12-01T06:50:00+00:00"
}
```

### `POST /api/register`
Registers a new `customer` account (`role` and `is_active` cannot be elevated via payload) and issues a Sanctum bearer token.
- **Auth Required:** No
- **Rate Limit:** `10` requests/minute per IP (`throttle:register`)
- **Request Body:**
  - `name` (`string`, required, max:120)
  - `email` (`string`, required, RFC email, max:255, unique)
  - `company_name` (`string`, nullable, max:150)
  - `phone` (`string`, nullable, max:40)
  - `password` (`string`, required, confirmed, min:8, letters, mixed case, numbers)
  - `password_confirmation` (`string`, required)
- **Response (`201 Created`):**
```json
{
  "success": true,
  "message": "Customer account registered.",
  "data": {
    "user": {
      "id": 5,
      "name": "API Customer",
      "email": "apicustomer@example.com",
      "role": "customer",
      "role_label": "Pelanggan",
      "company_name": "Demo Freight Co",
      "phone": null,
      "is_active": true,
      "created_at": "2026-12-01T06:50:00+00:00"
    },
    "token": "1|..."
  }
}
```

### `POST /api/login`
Authenticates an active user and returns a Sanctum token (`1440` min default TTL).
- **Auth Required:** No
- **Rate Limit:** `5` requests/minute per `email|IP` and `25` requests/minute per IP (`throttle:login`)
- **Request Body:**
  - `email` (`string`, required, email)
  - `password` (`string`, required)
  - `remember` (`boolean`, nullable)
- **Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Authenticated successfully.",
  "data": {
    "user": { "id": 2, "name": "Nadia Kusuma", "email": "operator@cargotrace.io", "role": "operator", "role_label": "Operator Logistik", "is_active": true },
    "token": "2|..."
  }
}
```
- **Inactive Account (`403 Forbidden`):** Revokes existing access, logs `API_LOGIN_BLOCKED_INACTIVE`, returns `"Your account has been deactivated."`.

### `POST /api/logout`
Revokes the current Sanctum bearer token.
- **Auth Required:** Yes (`auth:sanctum`, `active`)
- **Response (`200 OK`):** `{ "success": true, "message": "Logged out successfully." }`

### `GET /api/user`
Returns the authenticated user's profile (`UserResource`).
- **Auth Required:** Yes (`auth:sanctum`, `active`)

---

## 3. Authenticated Rate Limits

All routes inside `auth:sanctum` + `active` apply `throttle:api-authenticated`:
- **General authenticated API limit:** `120` requests/minute per authenticated user ID (or IP).
- **`GET /api/locations/geocode`:** additionally throttled at `20` requests/minute (`throttle:20,1`).
- **`GET /api/weather`:** additionally throttled at `30` requests/minute (`throttle:30,1`).

---

## 4. Shipment Endpoints

### `GET /api/shipments`
Lists shipments paginated (`15` per page by default; `per_page` accepts `10`, `25`, or `50`).
- **Role Access:** Admin & Operator see all shipments; Customer sees only `customer_id = auth()->id()`.
- **Query Parameters:**
  - `q` (`string`) — search shipment number, cargo type, carrier name/code, customer name/company (non-customers)
  - `status` (`string`) — `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`
  - `carrier_id`, `origin_location_id`, `destination_location_id` (`integer`)
  - `delay_status` (`string`) — `ALL`, `DELAYED`, `EARLY`, `ON_TIME`
  - `date_from`, `date_to` (`date`) — filter `expected_arrival` range
  - `sort_by` (`shipment_number`, `cargo_type`, `weight`, `expected_departure`, `expected_arrival`, `estimated_arrival`, `current_status`, `is_delayed`, `created_at`), `sort_dir` (`asc`, `desc`)
  - `page`, `per_page` (`10`, `25`, `50`)
- **Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Shipments retrieved successfully.",
  "data": [ { "id": 1, "shipment_number": "CT-2026-100001", "current_status": "IN_TRANSIT", "is_delayed": true, "delay_minutes": 840, "delay_severity": "MEDIUM" } ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 5
  }
}
```

### `POST /api/shipments`
Creates a shipment, its cargo `items`, and the initial `CREATED` tracking event.
- **Role Access:** Admin, Operator (`ShipmentPolicy::create`)
- **Request Body (`StoreShipmentRequest`):**
  - `shipment_number` (`string`, nullable, max:50, unique — auto-generated if omitted)
  - `customer_id` (`integer`, required, must exist in `users` with `role = 'customer'`)
  - `carrier_id` (`integer`, required, exists in `carriers`)
  - `origin_location_id` (`integer`, required, exists in `locations`)
  - `destination_location_id` (`integer`, required, exists in `locations`, must differ from `origin_location_id`)
  - `cargo_type` (`string`, required, max:100)
  - `weight` (`numeric`, required, min:0.01)
  - `volume` (`numeric`, required, min:0.001)
  - `expected_departure` (`date`, required)
  - `expected_arrival` (`date`, required, `after:expected_departure`)
  - `current_status` (`string`, nullable, one of `Shipment::STATUSES`)
  - `notes` (`string`, nullable, max:2000)
  - `items` (`array`, required, min:1) with `item_name` (req), `description` (req), `quantity` (int min:1), `unit` (req), `weight` (nullable), `volume` (nullable)
- **Response (`201 Created`):** Returns `{ "success": true, "message": "Shipment created successfully.", "data": ShipmentResource }`

### `GET /api/shipments/{shipment}`
Retrieves shipment details with customer, carrier, origin/destination locations, items, tracking events, and exceptions.
- **Role Access:** Admin, Operator, or owning Customer (`ShipmentPolicy::view`; `403` for other customers).

### `PUT/PATCH /api/shipments/{shipment}`
Updates shipment metadata and synchronizes cargo `items` (`UpdateShipmentRequest`).
- **Role Access:** Admin, Operator (`ShipmentPolicy::update`)
- **Lifecycle Guard:** Attempting to change `current_status` here throws `422` (`"Lifecycle status transitions must be performed via POST /api/shipments/{id}/tracking."`).

### `PATCH /api/shipments/{shipment}/eta`
Updates `estimated_arrival`, recomputes `delay_status`, `is_delayed`, `delay_minutes`, and `delay_severity` against `EtaService`, writes `eta_updated_at`/`eta_updated_by`, triggers delayed stakeholder notifications when newly delayed, and records `SHIPMENT_ETA_UPDATED`.
- **Role Access:** Admin, Operator (`UpdateEtaRequest`)
- **Request Body:**
  - `estimated_arrival` (`date`, required)
  - `delay_reason` (`string`, nullable, max:1000)

### `DELETE /api/shipments/{shipment}`
Deletes a shipment and records `SHIPMENT_DELETED` in `audit_logs`.
- **Role Access:** Admin only (`ShipmentPolicy::delete`)
- **Response (`200 OK`):** `{ "success": true, "message": "Shipment deleted successfully." }`

---

## 5. Tracking Event Endpoints

### `GET /api/shipments/{shipment}/tracking`
Returns chronological tracking events (`TrackingEventResource`) for a shipment.
- **Role Access:** Policy (`view` shipment — customers restricted to own shipments).

### `POST /api/shipments/{shipment}/tracking`
Appends an immutable tracking event and updates shipment status when transitioning forward.
- **Role Access:** Admin, Operator (`StoreTrackingEventRequest`)
- **Request Body:**
  - `status` (`string`, required — aliases `status_after_event`; must follow `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`)
  - `event_category` (`string`, `NORMAL` or `EXCEPTION`; defaults from `is_exception` if omitted)
  - `event_type` (`string`, nullable, one of `SHIPMENT_CREATED`, `CARRIER_BOOKED`, `CARGO_PICKED_UP`, `IN_TRANSIT_UPDATE`, `HUB_ARRIVAL`, `HUB_DEPARTURE`, `CUSTOMS_CLEARANCE`, `DELIVERED`, `EXCEPTION_REPORTED`)
  - `occurred_at` (`date`, required — cannot be earlier than the previous latest event)
  - `location_id` (`integer`, nullable, exists in `locations`)
  - `location_name` (`string`, nullable, max:150)
  - `latitude` (`numeric`, `-90..90`, required with `longitude`)
  - `longitude` (`numeric`, `-180..180`, required with `latitude`)
  - `description` (`string`, required, max:1500)
  - `is_exception` (`boolean`, nullable)
- **Response (`201 Created`):** Returns `{ "success": true, "message": "Tracking event logged successfully.", "data": TrackingEventResource }`.

---

## 6. Map, Geocoding & Weather Endpoints

### `GET /api/shipments/{shipment}/map`
Builds GIS route data (`origin`, `destination`, `tracking_points`, `location_panel_points`, `route_polyline`, `map_config`).
- **Role Access:** Policy (`view` shipment).

### `GET /api/locations/geocode`
Queries OpenStreetMap Nominatim coordinates server-side with caching and rate throttling (`20/min`).
- **Role Access:** Admin, Operator (`LocationPolicy::viewAny`)
- **Query Parameters:** `query` (`string`, required, min:2, max:200), `limit` (`integer`, nullable, 1..10)
- **Response (`200 OK`):** `{ "success": true, "message": "Geocoding results retrieved successfully.", "data": { "results": [...] } }` (`422` if geocoding fails or yields no valid coordinates).

### `GET /api/weather`
Retrieves Open-Meteo current weather telemetry (`WeatherService`) with 15-minute cache and `30/min` throttling.
- **Role Access:** Any active authenticated user (`admin`, `operator`, `customer`)
- **Query Parameters:** `latitude` (`required`, `-90..90`), `longitude` (`required`, `-180..180`), `location_name`, `city`, `country`, `force` (`boolean`)
- **Response (`200 OK` / `503`):** `{ "success": true, "message": "Weather data retrieved successfully.", "data": { ... } }`

---

## 7. Exception Endpoints

### `GET /api/shipments/{shipment}/exceptions`
Lists exceptions for a shipment.
- **Role Access:** Policy (`view` shipment).

### `POST /api/shipments/{shipment}/exceptions`
Reports a new exception (default status `OPEN`), logs an `EXCEPTION` tracking timeline entry unless `log_tracking_event=false`, notifies stakeholders, and writes `EXCEPTION_CREATED`.
- **Role Access:** Admin, Operator (`StoreExceptionRequest`)
- **Request Body:**
  - `exception_type` (`string`, required): `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`
  - `severity` (`string`, required): `LOW`, `MEDIUM`, `HIGH`
  - `description` (`string`, required, max:2000)
  - `detected_at` (`date`, nullable)
  - `log_tracking_event` (`boolean`, nullable)
- **Response (`201 Created`):** `ShipmentExceptionResource`

### `PATCH /api/exceptions/{exception}`
Updates exception status (`OPEN`, `INVESTIGATING`, `RESOLVED`) and `resolution_notes`.
- **Role Access:** Admin, Operator (`UpdateExceptionRequest`)

---

## 8. Carrier & Location Endpoints

### `GET /api/carriers` & `POST /api/carriers`
- `GET /api/carriers`: Paginated carrier list (Admin, Operator via `CarrierPolicy::viewAny`).
- `POST /api/carriers`: Admin only (`CarrierPolicy::create`). Requires `carrier_name`, unique `carrier_code`, `contact_person`, `email`, `phone`, `address`, optional `description`, `is_active` (`boolean`).

### `GET /api/locations` & `POST /api/locations`
- `GET /api/locations`: Paginated location list (Admin, Operator via `LocationPolicy::viewAny`).
- `POST /api/locations`: Admin only (`LocationPolicy::create`). Requires `location_name`, `city`, `country`, `address`, `latitude` (`-90..90`), `longitude` (`-180..180`), optional `description`.
