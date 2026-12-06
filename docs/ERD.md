# Database design

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (owns)"
    users ||--o{ shipments : "created_by"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "created_by"
    users ||--o{ app_notifications : "receives"
    users ||--o{ audit_logs : "performs"
    carriers ||--o{ shipments : "moves"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    locations ||--o{ tracking_events : "reported at"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ shipment_legs : "route"
    shipments ||--o{ tracking_events : "history"
    shipment_legs ||--o{ tracking_events : "reported on"
    locations ||--o{ shipment_legs : "origin/destination"
    shipments ||--o{ shipment_exceptions : "has"
```

## Cardinality and design decisions

- **users → shipments (1:N)**: one customer owns many shipments; `customer_id` is the ownership used for customer authorization.
- **carriers → shipments (1:N)** and **locations → shipments (1:N, twice)**: origin and destination are two separate foreign keys to the same table.
- **shipments → tracking_events (1:N)**: events are append-only history; the current location is derived from the newest event, not stored on the shipment.
- **shipments → shipment_legs (1:N)**: ordered SEA/AIR/LAND route segments; each tracking event keeps its leg reference and a transport-mode snapshot.
- **shipments → shipment_exceptions (1:N)**: a shipment can have several exceptions over its life; each has its own status and detected/resolved times.
- **shipments → shipment_items (1:N)**: cargo detail lines. Items are replaced when a shipment is edited.
- **audit_logs** use `entity_type + entity_id` (polymorphic style, no foreign key) so one table can audit every entity and survive deletions.
- `shipments.current_status` is stored (and indexed) for fast dashboards, but only `ShipmentService::changeStatus()` may change it.
- For a `DELIVERED` shipment, `estimated_arrival_at` holds the **actual** arrival time, which makes the on-time KPI a simple column comparison.
- Soft deletes are not used: deleting is admin-only and is recorded in `audit_logs`.
- `settings` is a small key/value table (e.g. `delay_threshold_hours`) editable by the administrator.

## Data dictionary

| Table | Important columns |
|---|---|
| `users` | id, name, email (unique), password (hashed), **role** (`admin`/`operator`/`customer`), **locale** (`id`/`en`, nullable) |
| `carriers` | id, name, code (unique), contact_email, phone, website, is_active |
| `locations` | id, name, type (PORT/AIRPORT/WAREHOUSE/BORDER/CUSTOMS/OTHER; default PORT), city, country, address, latitude, longitude |
| `shipments` | id, shipment_number (unique), customer_id, carrier_id, origin_location_id, destination_location_id, transport_mode (SEA/AIR/LAND/MIXED; default SEA), cargo_type, description, weight_kg, volume_cbm, declared_value (decimal, nullable), currency (ISO 4217, default IDR), expected_departure_at, expected_arrival_at, estimated_arrival_at, current_status (indexed), created_by |
| `shipment_legs` | id, shipment_id, leg_number, origin_location_id, destination_location_id, transport_mode (SEA/AIR/LAND); unique (shipment_id, leg_number) |
| `shipment_items` | id, shipment_id, description, quantity, weight_kg |
| `tracking_events` | id, shipment_id, shipment_leg_id (nullable), transport_mode (SEA/AIR/LAND snapshot; default SEA), event_type, status, occurred_at, location_id, latitude, longitude, description, is_exception, created_by; index (shipment_id, occurred_at) |
| `shipment_exceptions` | id, shipment_id, type, severity, status, description, detected_at, resolved_at, created_by; index (status) |
| `app_notifications` | id, user_id, title, message, url, read_at; index (user_id, read_at) |
| `audit_logs` | id, user_id, action, entity_type, entity_id, details (json), created_at; index (entity_type, entity_id), (action) |
| `settings` | id, key (unique), value |
| `personal_access_tokens` | Laravel Sanctum API tokens |
