# CargoTrace REST API

Base URL: `http://localhost:8000/api` · JSON in / JSON out · send `Accept: application/json`.
Authentication: Laravel Sanctum bearer token (`Authorization: Bearer <token>`).

## Conventions

| Situation | Status | Body |
|---|---|---|
| Success | 200 / 201 / 204 | resource under `data` (lists add `links` and `meta` for pagination) |
| Not authenticated | 401 | `{"message":"Unauthenticated."}` |
| Not allowed | 403 | `{"message":"This action is unauthorized."}` |
| Not found | 404 | `{"message":"Resource not found."}` |
| Validation error | 422 | `{"message":"...","errors":{"field":["..."]}}` |
| Server error | 500 | `{"message":"Server error."}` (never a stack trace) |

## Authentication

| Method | Endpoint | Notes |
|---|---|---|
| POST | `/register` | `name, email, password, password_confirmation`. Always creates a **customer**. Returns `token`. |
| POST | `/login` | `email, password`. Returns `token`. |
| POST | `/logout` | Revokes the current token. |
| GET | `/user` | Current user. |

## Shipments

| Method | Endpoint | Who |
|---|---|---|
| GET | `/shipments` | all (customer: own only). Filters: `search, status, carrier_id, origin_location_id, destination_location_id, from, to, delay (late/over_threshold/on_time), sort, dir, per_page, page` |
| POST | `/shipments` | admin, operator. Optional `transport_mode` (`SEA`, `AIR`, `LAND`, `MIXED`; defaults to `SEA`) and `legs` for MIXED. `GET /shipments` also accepts a `transport_mode` filter. |
| GET | `/shipments/{id}` | admin, operator, owner |
| PUT / PATCH | `/shipments/{id}` | admin; operator while not `DELIVERED`. PUT = full body, PATCH = partial; supports `transport_mode` and `legs` for MIXED. |
| DELETE | `/shipments/{id}` | admin |
| GET | `/shipments/{id}/tracking` | admin, operator, owner |
| POST | `/shipments/{id}/tracking` | admin, operator. `event_type, occurred_at, description` (+ `location_id, latitude, longitude, estimated_arrival_at`; MIXED shipments also require `shipment_leg_id`) |
| POST | `/shipments/{id}/status` | admin, operator. `status` (next valid status only); MIXED shipments also require `shipment_leg_id`. |
| GET | `/shipments/{id}/exceptions` | admin, operator, owner |
| POST | `/shipments/{id}/exceptions` | admin, operator. `type, severity, description` |
| PATCH | `/exceptions/{id}` | admin, operator. `status` |

Each shipment contains a `delay` object: `is_delayed, delay_hours, severity, threshold_hours, exceeds_threshold, reason`.

Shipment resources include `transport_mode` and an ordered `legs` array. SEA/AIR/LAND shipments use one automatically-created leg matching the shipment mode. MIXED (multimodal) requests must provide at least two connected legs from shipment origin to destination that combine at least two different modes (`SEA`, `AIR`, `LAND`):

```json
{
  "transport_mode": "MIXED",
  "legs": [
    {"origin_location_id": 1, "destination_location_id": 2, "transport_mode": "SEA"},
    {"origin_location_id": 2, "destination_location_id": 3, "transport_mode": "AIR"}
  ]
}
```

Tracking events include a `transport_mode` snapshot and `shipment_leg_id`. For MIXED shipments, tracking and status requests must identify a leg belonging to that shipment. Existing shipment and event records default to SEA. Locations expose `type` (`PORT`, `AIRPORT`, etc.); existing locations default to `PORT`.

## Reference data and dashboard

| Method | Endpoint | Who |
|---|---|---|
| GET / POST | `/carriers` | read: all · create: admin |
| GET / POST | `/locations` | read: admin, operator · create: admin |
| GET | `/dashboard` | all (customer: own data) |

## Example

```bash
curl -X POST http://localhost:8000/api/login -H "Accept: application/json" \
     -d "email=operator@gmail.com" -d "password=operator123"

curl "http://localhost:8000/api/shipments?status=IN_TRANSIT&per_page=5" \
     -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

## Declared value, currency and delay estimate

- `POST /shipments` and `PUT /shipments/{id}` accept optional `declared_value` (number, >= 0) and `currency` (one of `IDR, USD, EUR, SGD, MYR, JPY, CNY, AUD, GBP`; default `IDR`). The value is informational: CargoTrace does not process payments or convert currencies.
- Shipment responses include `declared_value`, `currency` and, inside `delay`, `delay_minutes` and a readable `delay_label` such as `5 h 30 min`.
- `GET /integrations/weather?lat=&lon=` (web session) now returns the current weather plus a 5-day `forecast` (date, condition, icon, max/min temperature, rain chance). Weather stays informational and is never used to predict delay.
