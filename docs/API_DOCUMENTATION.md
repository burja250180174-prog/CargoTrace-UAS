# CargoTrace API Documentation

**Base URL:** `http://localhost:8000/api`  
**Authentication:** Laravel Sanctum (`Authorization: Bearer <token>`)  
**Content-Type:** `application/json`

---

## Table of Contents

1. [Authentication](#1-authentication)
2. [Health Check](#2-health-check)
3. [Shipments](#3-shipments)
4. [Tracking Events](#4-tracking-events)
5. [Shipment Exceptions](#5-shipment-exceptions)
6. [Map & Weather](#6-map--weather)
7. [Carriers](#7-carriers)
8. [Locations](#8-locations)
9. [Pagination](#9-pagination)
10. [Error Responses](#10-error-responses)
11. [Rate Limiting](#11-rate-limiting)

---

## 1. Authentication

### POST /api/login

Authenticate and receive a Sanctum bearer token.

**Authentication required:** No

**Request body:**
```json
{
  "email": "admin@cargotrace.io",
  "password": "CargoAdmin!2026",
  "device_name": "postman"
}
```

**Success response — 200 OK:**
```json
{
  "token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz...",
  "user": {
    "id": 1,
    "name": "Rafi Pratama",
    "email": "admin@cargotrace.io",
    "role": "admin",
    "company_name": "CargoTrace Global HQ",
    "is_active": true
  }
}
```

**Error response — 422:**
```json
{
  "message": "The provided credentials are incorrect.",
  "errors": {
    "email": ["The provided credentials are incorrect."]
  }
}
```

---

### POST /api/register

Register a new user account. Accounts are created with the `customer` role by default.

**Authentication required:** No

**Request body:**
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "password": "SecurePass!123",
  "password_confirmation": "SecurePass!123",
  "company_name": "PT Maju Jaya",
  "phone": "+62 21 5550 9999",
  "device_name": "mobile"
}
```

**Success response — 201 Created:**
```json
{
  "token": "2|XxYyZzAaBbCcDdEe...",
  "user": {
    "id": 5,
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "role": "customer",
    "company_name": "PT Maju Jaya",
    "is_active": true
  }
}
```

---

### POST /api/logout

Revoke the current bearer token.

**Authentication required:** Yes

**Request body:** None

**Success response — 200 OK:**
```json
{
  "message": "Logged out successfully."
}
```

---

### GET /api/user

Return the authenticated user's profile.

**Authentication required:** Yes

**Success response — 200 OK:**
```json
{
  "data": {
    "id": 1,
    "name": "Rafi Pratama",
    "email": "admin@cargotrace.io",
    "role": "admin",
    "company_name": "CargoTrace Global HQ",
    "phone": "+62 21 5550 1001",
    "is_active": true,
    "created_at": "2026-11-27T08:00:00.000000Z"
  }
}
```

---

## 2. Health Check

### GET /api/health

**Authentication required:** No

**Success response — 200 OK:**
```json
{
  "status": "ok",
  "timestamp": "2026-12-01T03:00:00.000000Z"
}
```

---

## 3. Shipments

### GET /api/shipments

List shipments with optional filters and pagination.

**Authentication required:** Yes  
**Role access:** Admin and Operator see all; Customer sees own shipments only.

**Query parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `search` | string | Search in shipment_number, cargo_type, notes |
| `status` | string | Filter by status: `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED` |
| `carrier_id` | integer | Filter by carrier |
| `is_delayed` | boolean | Filter delayed shipments |
| `date_from` | date | Filter by expected_departure >= date |
| `date_to` | date | Filter by expected_departure <= date |
| `per_page` | integer | Results per page (default: 15, max: 100) |
| `page` | integer | Page number |

**Success response — 200 OK:**
```json
{
  "data": [
    {
      "id": 1,
      "shipment_number": "CT-20261127-0001",
      "customer": { "id": 3, "name": "Daniel Tanuwijaya" },
      "carrier": { "id": 1, "carrier_name": "Garuda Freight Lines", "carrier_code": "GFL" },
      "origin": { "id": 1, "location_name": "Pelabuhan Tanjung Priok", "city": "Jakarta", "country": "Indonesia" },
      "destination": { "id": 2, "location_name": "Pelabuhan Belawan", "city": "Medan", "country": "Indonesia" },
      "cargo_type": "Electronics",
      "weight": "1500.00",
      "volume": "12.500",
      "current_status": "IN_TRANSIT",
      "is_delayed": false,
      "delay_minutes": 0,
      "delay_severity": null,
      "expected_departure": "2026-11-28T08:00:00.000000Z",
      "expected_arrival": "2026-12-02T16:00:00.000000Z",
      "estimated_arrival": "2026-12-02T16:00:00.000000Z",
      "actual_arrival": null,
      "created_at": "2026-11-27T10:00:00.000000Z"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "last_page": 3, "per_page": 15, "total": 42 }
}
```

---

### POST /api/shipments

Create a new shipment.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "customer_id": 3,
  "carrier_id": 1,
  "origin_location_id": 1,
  "destination_location_id": 2,
  "cargo_type": "Electronics",
  "weight": 1500.00,
  "volume": 12.5,
  "expected_departure": "2026-12-05 08:00:00",
  "expected_arrival": "2026-12-10 16:00:00",
  "notes": "Handle with care."
}
```

**Success response — 201 Created:** Returns full shipment resource.

**Validation error — 422:**
```json
{
  "message": "The cargo type field is required.",
  "errors": {
    "cargo_type": ["The cargo type field is required."]
  }
}
```

---

### GET /api/shipments/{id}

Get full shipment details including items, latest tracking event, and ETA info.

**Authentication required:** Yes  
**Role access:** Admin/Operator (all); Customer (own shipments only → 403 otherwise)

**Success response — 200 OK:** Full shipment resource with nested relations.

**Error — 403 Forbidden:** Customer accessing another user's shipment.

**Error — 404 Not Found:** Shipment does not exist.

---

### PUT /api/shipments/{id}

Update a shipment.

**Authentication required:** Yes  
**Role access:** Admin, Operator  
**Note:** Shipments with status `DELIVERED` cannot be edited.

**Request body:** Same fields as `POST /api/shipments` (all optional for partial updates).

---

### DELETE /api/shipments/{id}

Delete a shipment.

**Authentication required:** Yes  
**Role access:** Admin only  
**Note:** Shipments with tracking events or exceptions cannot be deleted.

**Success response — 204 No Content**

---

### PATCH /api/shipments/{id}/eta

Update estimated arrival time and recalculate delay.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "estimated_arrival": "2026-12-04 20:00:00",
  "delay_reason": "Port congestion at Belawan"
}
```

**Success response — 200 OK:**
```json
{
  "data": {
    "id": 1,
    "estimated_arrival": "2026-12-04T20:00:00.000000Z",
    "is_delayed": true,
    "delay_minutes": 480,
    "delay_severity": "MEDIUM",
    "delay_reason": "Port congestion at Belawan"
  }
}
```

---

## 4. Tracking Events

### GET /api/shipments/{shipment_id}/tracking

List all tracking events for a shipment in chronological order.

**Authentication required:** Yes  
**Role access:** Admin/Operator (all); Customer (own only)

**Success response — 200 OK:**
```json
{
  "data": [
    {
      "id": 1,
      "shipment_id": 1,
      "event_type": "DEPARTURE",
      "status": "IN_TRANSIT",
      "status_after_event": "IN_TRANSIT",
      "event_category": "NORMAL",
      "occurred_at": "2026-11-28T08:30:00.000000Z",
      "location_name": "Pelabuhan Tanjung Priok",
      "latitude": "-6.1000000",
      "longitude": "106.8800000",
      "description": "Kapal berangkat dari pelabuhan asal",
      "is_exception": false,
      "created_by": { "id": 2, "name": "Nadia Kusuma" },
      "created_at": "2026-11-28T08:35:00.000000Z"
    }
  ]
}
```

---

### POST /api/shipments/{shipment_id}/tracking

Add a new tracking event.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "event_type": "ARRIVAL_AT_HUB",
  "occurred_at": "2026-11-29 14:00:00",
  "location_name": "Hub Surabaya",
  "latitude": -7.2504,
  "longitude": 112.7688,
  "description": "Kargo tiba di hub transit Surabaya"
}
```

**Validation rules:**
- `occurred_at` must be after the last tracking event's `occurred_at`.
- `latitude` must be between -90 and 90.
- `longitude` must be between -180 and 180.

**Success response — 201 Created:** Returns the new tracking event resource.

---

## 5. Shipment Exceptions

### GET /api/shipments/{shipment_id}/exceptions

List all exceptions for a shipment.

**Authentication required:** Yes  
**Role access:** Admin/Operator (all); Customer (own only)

**Success response — 200 OK:**
```json
{
  "data": [
    {
      "id": 1,
      "shipment_id": 1,
      "exception_type": "CUSTOMS_HOLD",
      "severity": "HIGH",
      "status": "OPEN",
      "description": "Dokumen bea cukai tidak lengkap",
      "detected_at": "2026-11-29T16:00:00.000000Z",
      "resolved_at": null,
      "resolution_notes": null,
      "reported_by": { "id": 2, "name": "Nadia Kusuma" },
      "resolved_by": null,
      "created_at": "2026-11-29T16:05:00.000000Z"
    }
  ]
}
```

---

### POST /api/shipments/{shipment_id}/exceptions

Report a new exception.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "exception_type": "CUSTOMS_HOLD",
  "severity": "HIGH",
  "description": "Dokumen bea cukai tidak lengkap",
  "detected_at": "2026-11-29 16:00:00"
}
```

**Exception types:** `CUSTOMS_HOLD`, `DAMAGE`, `LOST`, `DELAY`, `WRONG_ADDRESS`, `PORT_CONGESTION`, `DOCUMENTATION_ERROR`, `WEATHER_DELAY`, `OTHER`

**Severity levels:** `LOW`, `MEDIUM`, `HIGH`, `CRITICAL`

---

### PATCH /api/exceptions/{id}

Update exception status or add resolution notes.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "status": "RESOLVED",
  "resolution_notes": "Dokumen sudah dilengkapi dan kargo dilepas bea cukai"
}
```

**Status transitions:** `OPEN → INVESTIGATING → RESOLVED`

---

## 6. Map & Weather

### GET /api/shipments/{id}/map

Returns map data: origin, destination, and all tracking event coordinates.

**Authentication required:** Yes

**Success response — 200 OK:**
```json
{
  "shipment_number": "CT-20261127-0001",
  "origin": {
    "name": "Pelabuhan Tanjung Priok",
    "city": "Jakarta",
    "latitude": -6.1,
    "longitude": 106.88
  },
  "destination": {
    "name": "Pelabuhan Belawan",
    "city": "Medan",
    "latitude": 3.78,
    "longitude": 98.67
  },
  "current_location": {
    "name": "Hub Surabaya",
    "latitude": -7.2504,
    "longitude": 112.7688,
    "occurred_at": "2026-11-29T14:00:00.000000Z"
  },
  "tracking_points": [
    {
      "event_type": "DEPARTURE",
      "location_name": "Pelabuhan Tanjung Priok",
      "latitude": -6.1,
      "longitude": 106.88,
      "occurred_at": "2026-11-28T08:30:00.000000Z",
      "description": "Kapal berangkat"
    }
  ]
}
```

---

### GET /api/weather

Fetch weather data for given coordinates.

**Authentication required:** Yes

**Query parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `lat` | float | Yes | Latitude (-90 to 90) |
| `lon` | float | Yes | Longitude (-180 to 180) |

**Success response — 200 OK:**
```json
{
  "temperature": 29.4,
  "wind_speed": 12.3,
  "weather_code": 61,
  "weather_description": "Hujan Lebat",
  "latitude": -6.1,
  "longitude": 106.88,
  "cached": false
}
```

---

### GET /api/locations/geocode

Search for location coordinates by name.

**Authentication required:** Yes

**Query parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `q` | string | Yes | Location search query |
| `limit` | integer | No | Max results (default: 5) |

**Success response — 200 OK:**
```json
{
  "results": [
    {
      "display_name": "Pelabuhan Tanjung Priok, Jakarta Utara, DKI Jakarta, Indonesia",
      "latitude": "-6.1000000",
      "longitude": "106.8800000",
      "type": "harbour"
    }
  ]
}
```

---

## 7. Carriers

### GET /api/carriers

List all active carriers.

**Authentication required:** Yes  
**Role access:** All authenticated users

**Success response — 200 OK:**
```json
{
  "data": [
    {
      "id": 1,
      "carrier_name": "Garuda Freight Lines",
      "carrier_code": "GFL",
      "contact_person": "Andi Susanto",
      "email": "ops@garudafreight.id",
      "phone": "+62 21 5551 0001",
      "is_active": true
    }
  ]
}
```

---

### POST /api/carriers

Create a new carrier.

**Authentication required:** Yes  
**Role access:** Admin only

**Request body:**
```json
{
  "carrier_name": "Nusantara Cargo Express",
  "carrier_code": "NCE",
  "contact_person": "Siti Rahma",
  "email": "contact@nce.id",
  "phone": "+62 31 5551 0010",
  "address": "Jl. Pelabuhan No. 5, Surabaya"
}
```

---

## 8. Locations

### GET /api/locations

List all locations.

**Authentication required:** Yes

**Success response — 200 OK:**
```json
{
  "data": [
    {
      "id": 1,
      "location_name": "Pelabuhan Tanjung Priok",
      "city": "Jakarta",
      "country": "Indonesia",
      "address": "Jl. Enggano No. 1, Jakarta Utara",
      "latitude": "-6.1000000",
      "longitude": "106.8800000"
    }
  ]
}
```

---

### POST /api/locations

Create a new location.

**Authentication required:** Yes  
**Role access:** Admin, Operator

**Request body:**
```json
{
  "location_name": "Pelabuhan Makassar",
  "city": "Makassar",
  "country": "Indonesia",
  "address": "Jl. Hatta No. 1, Makassar",
  "latitude": -5.1477,
  "longitude": 119.4327
}
```

---

## 9. Pagination

All list endpoints return paginated responses in this format:

```json
{
  "data": [ ... ],
  "links": {
    "first": "http://localhost:8000/api/shipments?page=1",
    "last": "http://localhost:8000/api/shipments?page=5",
    "prev": null,
    "next": "http://localhost:8000/api/shipments?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 5,
    "per_page": 15,
    "to": 15,
    "total": 72
  }
}
```

---

## 10. Error Responses

| HTTP Status | Meaning |
|-------------|---------|
| `200 OK` | Request succeeded |
| `201 Created` | Resource created |
| `204 No Content` | Delete succeeded |
| `401 Unauthorized` | Missing or invalid token |
| `403 Forbidden` | Insufficient role or IDOR violation |
| `404 Not Found` | Resource does not exist |
| `422 Unprocessable Entity` | Validation failure |
| `429 Too Many Requests` | Rate limit exceeded |
| `500 Internal Server Error` | Unexpected server error |

**Standard error format:**
```json
{
  "message": "Human-readable error description.",
  "errors": {
    "field_name": ["Specific validation error message."]
  }
}
```

---

## 11. Rate Limiting

| Endpoint Group | Limit | Window |
|----------------|-------|--------|
| `POST /api/login` | 5 requests | Per minute, per IP |
| `POST /api/register` | 10 requests | Per minute, per IP |
| All authenticated API routes | 60 requests | Per minute, per user |

When rate limited, the API returns `429 Too Many Requests` with a `Retry-After` header indicating when requests may resume.
