# Location, Service Range & Delivery Route Tracking (Hackathon MVP)

This document explains how Apex Synergy implements **range-based branch discovery** and **delivery route tracking** in a lightweight, scalable way that works on both **SQLite** and **MySQL**—without paid map APIs or spatial extensions.

---

## 1. Architecture Overview

```mermaid
flowchart LR
    C["Customer (lat, lng)"] -->|"GET /restaurants/nearby"| NB["NearbyBranchController"]
    NB -->|"1. Bounding box (indexed SQL)"| DB1[("restaurant_branches")]
    NB -->|"2. Haversine + delivery_radius_km"| LS["LocationService"]

    B["Biker GPS (every 5-10s)"] -->|"POST /delivery/location"| DL["DeliveryLocationController"]
    DL -->|"Overwrite hot GPS"| DP[("delivery_partner_profiles")]
    DL -->|"Insert only if moved >= 25m"| DT[("delivery_locations")]

    U["Customer Tracking Poll"] -->|"GET /tracking/{trackingCode}"| DL
```

### Core Design Principles
1. **Two-stage geo filtering:** Use a fast SQL **bounding box** (`BETWEEN`) backed by a composite index first, then run exact **Haversine** math only on the filtered candidates.
2. **Cache menus per branch, not per customer:** Menu items don't depend on customer coordinates—only which branches are within range changes.
3. **Hot vs. Cold GPS storage:**
   - **Hot state** (`delivery_partner_profiles.current_latitude`, `current_longitude`, `location_updated_at`): always overwritten in place (1 row per biker).
   - **Cold history** (`delivery_locations`): appended only when a `tracking_code` is active **and** the biker moved at least **25 meters** from the previous recorded point.
4. **Public privacy allowlist:** Neither endpoint exposes NRC numbers, identity/business document paths, commission rates, or approval metadata.

---

## 2. Database Schema

### `restaurant_branches` (updated)
- Added `delivery_radius_km` (`DECIMAL(5,2)`, default `5.00`) — per-branch delivery coverage limit.
- Added composite index `branch_geo_lookup_idx` on `(approval_status, operating_status, latitude, longitude)` for fast bounding-box pre-filtering.

### `delivery_locations` (new)
| Column | Type | Notes |
| --- | --- | --- |
| `id` | `BIGINT` | Primary key |
| `delivery_partner_profile_id` | `BIGINT` (FK) | References `delivery_partner_profiles.id` (`cascadeOnDelete`) |
| `tracking_code` | `VARCHAR(64)` | Nullable route identifier (links cleanly to `deliveries` later) |
| `latitude` | `DECIMAL(10,7)` | ~1 cm precision |
| `longitude` | `DECIMAL(10,7)` | ~1 cm precision |
| `recorded_at` | `TIMESTAMP` | Time breadcrumb was recorded |

Indexes:
- `(delivery_partner_profile_id, recorded_at)`
- `(tracking_code, recorded_at)`

---

## 3. Service Layer (`app/Services/LocationService.php`)

- **`boundingBox($lat, $lng, $radiusKm)`** — calculates `min_lat`, `max_lat`, `min_lng`, `max_lng` for indexed SQL filtering.
- **`distanceKm($lat1, $lng1, $lat2, $lng2)`** — pure PHP Haversine great-circle distance in kilometers.
- **`shouldRecordBreadcrumb($lastLat, $lastLng, $newLat, $newLng, $minDistanceMeters = 25.0)`** — prevents stationary bikers from flooding `delivery_locations`.

---

## 4. API Endpoints

### A. Find Nearby Available Branches
`GET /restaurants/nearby` *(public)*

Query parameters:
- `lat` *(required, `-90..90`)*
- `lng` *(required, `-180..180`)*
- `radius_km` *(optional, `0.5..50`, default `5`)*

Filtering rules:
1. Branch must have `approval_status = 'approved'` and `operating_status = 'online'`.
2. Parent `restaurant_profiles` record must also have `approval_status = 'approved'`.
3. Exact Haversine distance must be `<= min(radius_km, branch.delivery_radius_km)`.
4. Sorted ascending by `distance_km`.

Example response:
```json
{
  "data": [
    {
      "id": 1,
      "name": "Downtown Branch",
      "slug": "apex-kitchen-downtown",
      "phone": "09111222333",
      "address": "Downtown Yangon",
      "city": "Yangon",
      "township": "Kyauktada",
      "latitude": 16.774,
      "longitude": 96.158,
      "delivery_radius_km": 5,
      "distance_km": 1.24,
      "minimum_order_amount": 0,
      "average_preparation_time": 20,
      "operating_status": "online",
      "restaurant": {
        "id": 1,
        "name": "Apex Kitchen",
        "slug": "apex-kitchen",
        "logo": null
      }
    }
  ],
  "meta": {
    "center": { "lat": 16.78, "lng": 96.16 },
    "radius_km": 5,
    "count": 1
  }
}
```

### B. Update Biker Live Location
`POST /delivery/location` *(requires `auth`, `account.active`, `role:delivery_partner`)*

Request body:
```json
{
  "latitude": 16.785,
  "longitude": 96.162,
  "tracking_code": "ORD-20261221-000001"
}
```

Behavior:
- Always overwrites `current_latitude`, `current_longitude`, and `location_updated_at` on `delivery_partner_profiles`.
- Appends a row to `delivery_locations` only if `tracking_code` is provided **and** the biker moved `>= 25` meters from the last recorded breadcrumb for that `tracking_code`.

Example response:
```json
{
  "current_location": {
    "latitude": 16.785,
    "longitude": 96.162,
    "updated_at": "2026-12-21T15:40:00+06:30"
  },
  "breadcrumb_recorded": true,
  "tracking_code": "ORD-20261221-000001"
}
```

### C. Get Live Position & Route Trail
`GET /tracking/{trackingCode}` *(requires `auth`, `account.active`)*

Returns `404` if no breadcrumbs exist for the code. Otherwise returns the partner's latest position and ordered route points (without sensitive fields like NRC, email, phone, or document paths).

```json
{
  "tracking_code": "ORD-20261221-000001",
  "partner": {
    "vehicle_type": "motorcycle",
    "availability_status": "busy",
    "current_latitude": 16.785,
    "current_longitude": 96.162,
    "location_updated_at": "2026-12-21T15:40:00+06:30"
  },
  "route": [
    { "latitude": 16.78, "longitude": 96.16, "recorded_at": "2026-12-21T15:39:50+06:30" },
    { "latitude": 16.785, "longitude": 96.162, "recorded_at": "2026-12-21T15:40:00+06:30" }
  ]
}
```

---

## 5. Production Upgrade Path

When traffic grows beyond the hackathon MVP:

| Concern | MVP (Current) | Production Scale |
| --- | --- | --- |
| **Zone Filtering** | Bounding box + Haversine + `delivery_radius_km` | PostGIS or MySQL Spatial `POLYGON` (`SPATIAL INDEX`, `ST_Contains`) |
| **Menu Caching** | Direct DB queries | Redis cache per branch (`branch:{id}:menu`) |
| **Live GPS Storage** | `delivery_partner_profiles` row | Redis (`GEOADD` / `GEOSEARCH`) for nearest-biker dispatch |
| **Real-time Tracking** | Client polls every 5–10s | Laravel Reverb (WebSockets) broadcasting on private `order.{id}` channel |
| **History Retention** | Keep all rows in `delivery_locations` | Scheduled command pruning rows older than 7–30 days |

---

## 6. Key Files

- `database/migrations/2026_12_21_100007_create_restaurant_branches_table.php`
- `database/migrations/2026_12_21_100009_create_delivery_locations_table.php`
- `app/Services/LocationService.php`
- `app/Models/DeliveryLocation.php`
- `app/Http/Controllers/NearbyBranchController.php`
- `app/Http/Controllers/DeliveryLocationController.php`
- `tests/Feature/LocationAndTrackingMvpTest.php`

---

## 7. Real-Time Broadcasting (Laravel Reverb / Echo)

Broadcasting is configured in `config/broadcasting.php` and private channel authorization is defined in `routes/channels.php` (registered in `bootstrap/app.php`).

### Required Environment Keys (do NOT commit secrets)
```env
BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=database

REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

### Private Channels
| Channel | Authorized Users | Events |
| --- | --- | --- |
| `private-orders.{order}` | Customer, owning restaurant, assigned partner, admin | `order.placed`, `order.status.updated`, `payment.status.updated`, `delivery.offer.updated`, `delivery.partner.assigned`, `delivery.location.updated` |
| `private-restaurants.{restaurantProfile}` | Owning restaurant, admin | `order.placed`, `order.status.updated`, `delivery.partner.assigned` |
| `private-delivery-partners.{deliveryPartnerProfile}` | Owning delivery partner, admin | `delivery.offer.created`, `delivery.offer.updated`, `delivery.partner.assigned` |
| `private-dispatch.admin` | Admin with `deliveries.assign` permission | `delivery.offer.updated` |

### Broadcast Event Payloads (Minimal, After-Commit)
All broadcast events implement `ShouldBroadcast` and `ShouldDispatchAfterCommit` so rolled-back transactions never publish updates.

| Event Name | Class | Key Payload Fields |
| --- | --- | --- |
| `order.placed` | `OrderPlaced` | `order_id`, `order_number`, `order_status`, `branch_id`, `total_amount`, `placed_at` |
| `order.status.updated` | `OrderStatusUpdated` | `order_id`, `order_number`, `previous_status`, `order_status`, `updated_at` |
| `payment.status.updated` | `PaymentStatusUpdated` | `order_id`, `payment_id`, `previous_status`, `payment_status`, `payment_method`, `updated_at` |
| `delivery.offer.created` | `DeliveryOfferCreated` | `delivery_request_id`, `order_id`, `order_number`, `delivery_fee`, `branch`, `offered_at`, `expires_at` *(no customer address/phone)* |
| `delivery.offer.updated` | `DeliveryOfferUpdated` | `delivery_request_id`, `order_id`, `previous_status`, `status`, `updated_at` *(no customer address/phone)* |
| `delivery.partner.assigned` | `DeliveryPartnerAssigned` | `order_id`, `delivery_id`, `tracking_token`, `delivery_status`, `vehicle_type`, `assigned_at` |
| `delivery.location.updated` | `DeliveryLocationUpdated` | `order_id`, `delivery_id`, `latitude`, `longitude`, `accuracy_meters`, `recorded_at` |

### Processes for Real-Time Delivery
```bash
composer run dev
```
This starts `php artisan serve`, `php artisan queue:listen --tries=1`, `php artisan reverb:start`, and `npm run dev` concurrently. To start only the backend real-time processes:
```bash
php artisan reverb:start
php artisan queue:listen --tries=1
```

### Frontend Echo Integration
Frontend real-time wiring is implemented in:
- `resources/js/echo.js` — initializes Laravel Echo with Reverb from `VITE_REVERB_*` env keys (gracefully disabled when `VITE_REVERB_APP_KEY` is unset).
- `resources/js/realtime.js` — exposes `window.apexRealtime` helpers with dot-prefixed event listeners and automatic tracking polling fallback when WebSockets are unavailable or disconnected:
  - `window.apexRealtime.subscribeOrder(orderId, handlers, { pollUrl, pollIntervalSeconds })`
  - `window.apexRealtime.subscribeRestaurant(restaurantProfileId, handlers)`
  - `window.apexRealtime.subscribeDeliveryPartner(deliveryPartnerProfileId, handlers)`
  - `window.apexRealtime.subscribeDispatchAdmin(handlers)`

Add these Vite keys to your local `.env` (pointing to your local/deployed Reverb values) and run `npm run build` or `npm run dev`:
```env
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

### Fallback Polling Contract
Clients that cannot connect via WebSocket should poll:
- `GET /orders/{order}/tracking` (preferred) or `GET /tracking/{trackingCode}` every `config('location.tracking_poll_interval_seconds')` seconds (default `5`).
