# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a web-based shipment tracking platform built with **Laravel**. It is designed for logistics administrators, operators, and customers. It brings the shipment lifecycle, tracking timelines, route maps, ETA/delay detection, and exception handling into one system, with both a web interface and a secure REST API.

---

## Table of Contents

1. [Problem Statement](#problem-statement)
2. [Key Features](#key-features)
3. [Tech Stack](#tech-stack)
4. [Architecture](#architecture)
5. [Getting Started](#getting-started)
6. [Demo Accounts](#demo-accounts)
7. [Configuration](#configuration)
8. [Roles & Permissions](#roles--permissions)
9. [Shipment Lifecycle](#shipment-lifecycle)
10. [Transport Modes & Multimodal Routes](#transport-modes--multimodal-routes)
11. [ETA & Delay Rules](#eta--delay-rules)
12. [REST API](#rest-api)
13. [Testing](#testing)
14. [Project Structure](#project-structure)
15. [Troubleshooting](#troubleshooting)

---

## Problem Statement

In multi-party logistics, shipment information is often scattered across carriers and spreadsheets:

- Customers cannot see where their cargo is or how it got there.
- Delays and exceptions (customs holds, weather, port congestion) are noticed too late.
- Operators need a structured dashboard and clear rules to decide what to follow up first.

CargoTrace addresses this with strict backend status rules, an append-only tracking history, automatic ETA and delay assessment, exception management, and integrations with external geocoding and weather services.

---

## Key Features

- **Role-based access control** for **Administrator**, **Logistics Operator**, and **Customer**. Authorization is enforced on the server with Policies and Form Requests. Customers only see their own shipments.
- **Deterministic shipment lifecycle.** Status changes follow a fixed order (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`). Invalid jumps and rollbacks are rejected by the backend.
- **Tracking history and live map.** Tracking events are recorded chronologically and shown on an interactive **Leaflet + OpenStreetMap** map with origin, destination, waypoints, and the route.
- **Dedicated Tracking page** (`/tracking`). Search by tracking number (case-insensitive, partial match allowed) to see progress, ETA, current location, route map, and timeline.
- **Multimodal transport.** Shipments can be **Sea**, **Air**, **Land**, or **Mixed**. Mixed shipments are split into route legs, each with its own mode.
- **ETA and delay engine.** Compares the estimated arrival with the expected arrival and classifies delay severity (`LOW`, `MEDIUM`, `HIGH`) using a configurable threshold.
- **Exception management.** Types include `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`. Statuses are `OPEN`, `INVESTIGATING`, and `RESOLVED`.
- **External integrations.** Geocoding through OpenStreetMap Nominatim and weather through Open-Meteo, called with the Laravel HTTP Client with timeouts and graceful fallbacks. No API key is required.
- **Operational dashboard.** KPI cards with 30-day change, status donut chart, shipments-by-mode chart, recent shipments, and weekly/monthly/yearly summaries.
- **Notifications and audit log.** In-app notifications and an audit trail for critical changes.
- **Bilingual UI.** Indonesian and English with an ID | EN switcher. The choice is saved on the user account.
- **Password reset.** Forgot-password flow with email links. In local mode (`MAIL_MAILER=log`) the reset link is shown on the page so the feature can be tried without a mail server.
- **Declared cargo value.** Stored with a currency (IDR, USD, EUR, SGD, MYR, JPY, CNY, AUD, GBP). Values are informational only; there is no payment processing or currency conversion.
- **REST API** secured with **Laravel Sanctum** bearer tokens.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL 8+ / MariaDB (SQLite also works) |
| ORM | Eloquent, migrations, seeders |
| Frontend | Blade templates, Tailwind CSS 4, vanilla JavaScript (Fetch API) |
| Build tool | Vite |
| Maps & charts | Leaflet.js (OpenStreetMap), Chart.js |
| API & security | Laravel Sanctum, Policies, CSRF/XSS protection, rate limiting |
| Testing | PHPUnit (feature tests) |

---

## Architecture

CargoTrace uses a layered architecture so that controllers stay thin and business rules live in services.

```text
Browser / API client
        │
        ▼
Routes + Middleware (auth, Sanctum, role check, locale)
        │
        ▼
Form Requests (validation + authorization)  →  Policies
        │
        ▼
Controllers (HTTP in / HTTP out)
        │
        ▼
Services
  ShipmentService · TrackingService · EtaService · ExceptionService
  DashboardService · NotificationService · AuditService · SettingService
  WeatherService · GeocodingService
        │
        ▼
Eloquent models → Database      External APIs (Open-Meteo, Nominatim)
```

Typical request flow: **Route → Form Request → Controller → Service → Model → View**.

---

## Getting Started

### Requirements

- PHP **8.3** or newer (with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`)
- Composer
- MySQL / MariaDB (for example via XAMPP or Laragon)
- Internet access in the browser (Leaflet and Chart.js are loaded from a CDN)
- Node.js is **only** needed if you change CSS or JS

### Installation

```bash
# 1. Install PHP dependencies (skip if the vendor folder is already present)
composer install

# 2. Create the environment file and app key
cp .env.example .env
php artisan key:generate

# 3. Create an empty database named "cargotrace" (phpMyAdmin or MySQL CLI),
#    then check DB_* values in .env

# 4. Create tables and load demo data
php artisan migrate --seed

# 5. Start the development server
php artisan serve
```

Open **http://localhost:8000** and sign in with a demo account.

> `php artisan migrate:fresh --seed` drops every table and rebuilds it. Use it for demo data only, never on data you want to keep.

### Using SQLite instead of MySQL

In `.env`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Then create the file (`touch database/database.sqlite`) and run `php artisan migrate --seed`.

### Frontend assets

Compiled assets are included in `public/build`, so `npm` is not required to run the app. To change CSS/JS:

```bash
npm install
npm run dev      # development with hot reload
npm run build    # production build
```

---

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@gmail.com` | `admin123` |
| Operator | `operator@gmail.com` | `operator123` |
| Customer 1 | `customer@gmail.com` | `123456` |
| Customer 2 | `customer2@gmail.com` | `234567` |

The seeder also creates demo carriers, ports/locations along a Southeast Asia → Europe corridor, and sample shipments (sea, air, land, and multimodal).

> These accounts are for demonstration only. Change or remove them before any real deployment.

---

## Configuration

Project-specific settings live in `config/cargotrace.php` and are controlled from `.env`:

| Variable | Default | Description |
|---|---|---|
| `CARGOTRACE_DELAY_THRESHOLD` | `12` | Hours of lateness before a shipment is flagged as delayed. Admins can also change it live on the **Configuration** page. |
| `CARGOTRACE_CURRENCY` | `IDR` | Default currency for declared cargo value. |
| `CARGOTRACE_GROUP_NAME` | `Group A` | Scenario label shown in the app. |
| `CARGOTRACE_GROUP_ROUTE` | `Southeast Asia to Europe` | Scenario route label. |
| `CARGOTRACE_GROUP_EXCEPTION` | `CUSTOMS_HOLD` | Primary exception highlighted for the scenario. |
| `CARGOTRACE_GROUP_KPI` | `On-time delivery rate` | KPI highlighted for the scenario. |
| `WEATHER_API_URL` | Open-Meteo forecast URL | Weather provider endpoint. |
| `WEATHER_API_TIMEOUT` | `5` | Weather request timeout (seconds). |
| `WEATHER_API_KEY` | empty | Only for providers that need a key. |
| `GEOCODING_URL` | Nominatim search URL | Geocoding provider endpoint. |
| `GEOCODING_TIMEOUT` | `5` | Geocoding request timeout (seconds). |
| `GEOCODING_USER_AGENT` | `CargoTrace-UAS/1.0 (...)` | Required by the Nominatim usage policy. Put your contact email here. |
| `APP_LOCALE` | `id` | Default UI language (`id` or `en`). |

### Email (password reset)

With `MAIL_MAILER=log` (default), emails are written to `storage/logs` and the reset link is displayed on the page. For real email, for example Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS="noreply@yourdomain.com"
```

Use a Gmail **App Password**, not your normal password.

---

## Roles & Permissions

| Capability | Admin | Operator | Customer |
|---|:-:|:-:|:-:|
| View dashboard | ✅ | ✅ | ✅ (own data) |
| View / track shipments | ✅ all | ✅ all | ✅ own only |
| Create / edit shipments | ✅ | ✅ | ❌ |
| Change shipment status | ✅ | ✅ | ❌ |
| Add tracking events | ✅ | ✅ | ❌ |
| Create / resolve exceptions | ✅ | ✅ | ❌ |
| View carriers & locations | ✅ | ✅ | ❌ |
| Create / edit / delete carriers & locations | ✅ | ❌ | ❌ |
| Manage users | ✅ | ❌ | ❌ |
| Audit log | ✅ | ❌ | ❌ |
| System configuration | ✅ | ❌ | ❌ |
| Notifications & language preference | ✅ | ✅ | ✅ |

Rules are enforced on the server by Policies, Form Requests, and the `role` middleware. Hiding a button in the UI is never the only protection.

---

## Shipment Lifecycle

```text
CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED
```

- Each change is validated by `ShipmentService::changeStatus()`.
- Skipping steps (for example `CREATED → DELIVERED`) or going backwards is rejected with an error message.
- Every valid change creates a tracking event, an audit log entry, and a notification.
- Tracking events are append-only, so history is never rewritten.

---

## Transport Modes & Multimodal Routes

| Mode | Code |
|---|---|
| Sea | `SEA` |
| Air | `AIR` |
| Land | `LAND` |
| Multimodal | `MIXED` |

For `MIXED` shipments the route is split into **legs**, and each leg has its own mode (for example Land → Sea → Air). Validation rules:

- Legs must connect: each leg starts where the previous one ends, from the shipment origin to its destination.
- A multimodal shipment must contain **at least two different modes**.

The list view can be filtered by mode, the dashboard shows shipments per mode, and the map uses different markers for ports, warehouses, borders, and customs points.

---

## ETA & Delay Rules

- **Late** means the estimated arrival is later than the expected arrival.
- A shipment is flagged as delayed when lateness exceeds `CARGOTRACE_DELAY_THRESHOLD` hours (default 12).
- Severity by hours late: **LOW** up to 6, **MEDIUM** over 6 up to 24, **HIGH** over 24.
- Logic lives in `app/Services/EtaService.php` and is covered by automated tests.

---

## REST API

Base URL: `http://localhost:8000/api`. Responses are JSON with a consistent error shape: `{"message": "...", "errors": {...}}`. Stack traces are never exposed.

Authenticate with a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
```

| Method | Endpoint | Description |
|---|---|---|
| POST | `/register` | Register an account (rate limited) |
| POST | `/login` | Log in and receive a token (rate limited) |
| POST | `/logout` | Revoke the current token |
| GET | `/user` | Current user |
| GET | `/dashboard` | Dashboard metrics |
| GET | `/shipments` | List shipments (filtering, pagination) |
| POST | `/shipments` | Create a shipment |
| GET | `/shipments/{id}` | Shipment details |
| PUT/PATCH | `/shipments/{id}` | Update a shipment |
| DELETE | `/shipments/{id}` | Delete a shipment |
| POST | `/shipments/{id}/status` | Change status (validated transition) |
| GET | `/shipments/{id}/tracking` | Tracking history |
| POST | `/shipments/{id}/tracking` | Add a tracking event |
| GET | `/shipments/{id}/exceptions` | List exceptions |
| POST | `/shipments/{id}/exceptions` | Report an exception |
| PATCH | `/exceptions/{id}` | Update or resolve an exception |
| GET / POST | `/carriers` | List / create carriers |
| GET / POST | `/locations` | List / create locations |

Example:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"operator@gmail.com","password":"operator123"}'
```

More detail: `docs/API.md`, the database diagram in `docs/ERD.md`, and the Postman collection in `docs/postman/`.

---

## Testing

```bash
php artisan test
```

The test suite covers authentication, password reset, language switching, role permissions, shipment CRUD and status transitions, tracking events, ETA rules, exceptions, multimodal and land routes, currency, external-API fallbacks, the tracking page, and the REST API.

---

## Project Structure

```text
cargotrace/
├─ app/
│  ├─ Enums/                 TransportMode
│  ├─ Http/
│  │  ├─ Controllers/        Web controllers (+ Api/ for REST)
│  │  ├─ Middleware/         EnsureRole, SetLocale
│  │  ├─ Requests/           Validation + authorization
│  │  └─ Resources/          JSON API resources
│  ├─ Models/                Eloquent models
│  ├─ Policies/              Authorization rules
│  ├─ Services/              Business logic
│  └─ Support/               Helpers (Money, ShipmentMap)
├─ config/cargotrace.php     Project settings
├─ database/                 Migrations, seeders, factories
├─ docs/                     API.md, ERD.md, Postman collection
├─ lang/                     Indonesian / English translations
├─ resources/                Blade views, CSS, JS
├─ routes/                   web.php, api.php
└─ tests/                    Feature tests
```

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `SQLSTATE[HY000] [2002] connection refused` | MySQL is not running, or `DB_*` in `.env` is wrong. Start MySQL and create the `cargotrace` database. |
| `No application encryption key` | Run `php artisan key:generate`. |
| Styles or scripts missing | Make sure `public/build` exists, or run `npm install && npm run build`. |
| Config changes not applied | Run `php artisan config:clear`. |
| Stale views or routes after an update | Run `php artisan optimize:clear`. |
| Map or charts not showing | Leaflet and Chart.js load from a CDN, so check your internet connection. |
| Weather or geocoding shows a fallback | The external API timed out. This is handled gracefully; retry later. |
| Error pages show too little | Set `APP_DEBUG=true` locally (never in production) and check `storage/logs/laravel.log`. |

---

## License

This project is for educational use. Add your preferred license here.