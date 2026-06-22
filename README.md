# Telematics Data Ingestion & Reporting API

A Symfony REST API for ingesting GNSS + AVL telemetry from Teltonika FMC650 devices and reporting aggregated metrics per vehicle.

---

## Requirements

- [Docker](https://docs.docker.com/get-docker/) ≥ 24
- [Docker Compose](https://docs.docker.com/compose/install/) ≥ 2.20

---

## Setup & Running

### 1. Clone the repository

```bash
git clone <repository-url>
cd <repository-directory>
```

### 2. Start the containers

```bash
docker compose up -d --build
```

### 3. Install dependencies

```bash
docker compose exec php composer install
```

### 4. Set up the database

```bash
docker compose exec php php bin/console doctrine:database:create --if-not-exists
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

The API is now available at **http://localhost:8080**.

---

## Resetting the Database

```bash
docker compose exec php php bin/console doctrine:database:drop --force --if-exists
docker compose exec php php bin/console doctrine:database:create
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

---

## Running Tests

```bash
# Set up the test database (first time only)
docker compose exec php php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec php php bin/console doctrine:migrations:migrate --env=test --no-interaction

# Run all tests
docker compose exec php php bin/phpunit

# Unit tests only
docker compose exec php php bin/phpunit tests/Service

# Functional tests only
docker compose exec php php bin/phpunit tests/Controller
```

---

## API Documentation

Base URL: `http://localhost:8080`

All endpoints accept and return `application/json`. No authentication required.

---

### POST `/api/ingest`

Ingests a batch of telemetry records from a device.

#### Payload format

The payload mirrors the Teltonika FMC650 protocol — all parameters including GNSS fields are in a single flat `io` object per record. There is no separate GNSS wrapper.

The API accepts two key styles, which can be mixed freely within the same request:

- **Numeric keys** — AVL parameter IDs as sent by the device or a dumb gateway that converts binary to JSON without mapping field names.
- **Named keys** — human-readable equivalents sent by a smarter gateway or integration layer.

Both are fully equivalent.

#### Request — named keys

```json
{
  "records": [
    {
      "io": {
        "timestamp": 1781849860.548,
        "latitude": 54.6872,
        "longitude": 25.2797,
        "altitude": 112,
        "speed": 0,
        "ignition": 1,
        "movement": 0,
        "gsmSignal": 4,
        "totalOdometer": 128340000,
        "engineTotalFuelUsed": 47200000,
        "vehicleRegistrationNumberPart1": "ABC",
        "vehicleRegistrationNumberPart2": "123"
      }
    }
  ]
}
```

#### Request — numeric keys (raw protocol style)

```json
{
  "records": [
    {
      "io": {
        "1": 1781849860.548,
        "2": 54.6872,
        "3": 25.2797,
        "4": 112,
        "24": 0,
        "239": 1,
        "240": 0,
        "21": 4,
        "216": 128340000,
        "86": 47200000,
        "231": "ABC",
        "232": "123"
      }
    }
  ]
}
```

#### Field reference

| Named key | Numeric key | Required | Description |
|---|---|---|---|
| `records` | — | Yes | Non-empty array of telemetry records |

**`io` object (all parameters):**

| Named key | Numeric key | Required | Unit / values |
|---|---|---|---|
| `timestamp` | `1` | Yes | Unix epoch seconds (float) |
| `latitude` | `2` | Yes | WGS84 decimal degrees |
| `longitude` | `3` | Yes | WGS84 decimal degrees |
| `altitude` | `4` | No | Metres above sea level |
| `speed` | `24` | No | km/h |
| `ignition` | `239` | No | 0 = Off, 1 = On |
| `movement` | `240` | No | 0 = Still, 1 = Moving |
| `gsmSignal` | `21` | No | 1 – 5 |
| `totalOdometer` | `216` | No | metres (cumulative) |
| `engineTotalFuelUsed` | `86` | No | millilitres (cumulative) |
| `vehicleRegistrationNumberPart1` | `231` | No | plate part 1 |
| `vehicleRegistrationNumberPart2` | `232` | No | plate part 2 |

Unknown keys are ignored.

The `timestamp` field is a Unix epoch float sent by the device. It is stored as `TIMESTAMP(0)` (second-level precision) in the database. Sub-second precision is intentionally discarded — FMC650 devices do not send more than one record per second per vehicle, so second-level precision is sufficient for deduplication.

#### Responses

`202 Accepted`
```json
{
  "accepted": 2,
  "rejected": 0,
  "errors": []
}
```

`400 Bad Request` — malformed payload or missing required fields.
```json
{
  "error": "Validation failed",
  "violations": ["records: This collection should contain 1 element or more."]
}
```

`422 Unprocessable Entity` — every record was rejected.
```json
{
  "accepted": 0,
  "rejected": 1,
  "errors": [
    { "index": 0, "reason": "Missing required fields: timestamp, latitude and longitude are required" }
  ]
}
```

---

### GET `/api/report`

Returns distance travelled and fuel consumed for a vehicle over a time range.

#### Query parameters

| Parameter | Required | Format | Description |
|-----------|----------|--------|-------------|
| `vehicle` | Yes | string | Full registration number (part1 + part2), e.g. `ABC123` |
| `from` | Yes | ISO 8601 | Range start (inclusive), e.g. `2026-06-18T00:00:00+00:00` |
| `to` | Yes | ISO 8601 | Range end (inclusive), e.g. `2026-06-18T23:59:59+00:00` |

#### Example

```
GET /api/report?vehicle=ABC123&from=2026-06-18T00:00:00+00:00&to=2026-06-18T23:59:59+00:00
```

`200 OK`
```json
{
  "vehicle": "ABC123",
  "from": "2026-06-18T00:00:00+00:00",
  "to": "2026-06-18T23:59:59+00:00",
  "distanceKm": 1.2,
  "fuelConsumedLitres": 1.5,
  "recordCount": 2
}
```

`recordCount` is included because distance and fuel are calculated as `last − first` on cumulative counters. A result of `distanceKm: 0` could mean the vehicle genuinely did not move, or it could mean only one record was found and no delta could be calculated. `recordCount` lets the caller tell the difference without making a second request.

`400 Bad Request` — missing or invalid parameters.
```json
{
  "error": "Validation failed",
  "violations": ["to: 'to' must be after 'from'."]
}
```

`404 Not Found` — unknown vehicle or no data in range.
```json
{
  "error": "No records found for vehicle 'ABC123' in the requested range."
}
```
