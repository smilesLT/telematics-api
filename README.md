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
git clone git clone https://github.com/smilesLT/telematics-api.git
cd telematics-api
```

### 2. Start the containers

```bash
docker compose up -d --build
```

### 3. Set up the database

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

## Design Decisions

**Payload structure**
The task says "designing the payload structure is part of the task". The payload mirrors the Teltonika FMC650 protocol — all parameters including GNSS fields (timestamp, latitude, longitude, altitude, speed) are in a single flat `io` object per record, identified by AVL parameter IDs. In production, a device sends data in binary TCP format to a gateway, which decodes it and forwards it to the API as JSON. The API accepts both numeric AVL IDs (e.g. `"216"`) and named equivalents (e.g. `"totalOdometer"`) interchangeably — numeric keys match the raw protocol; named keys match what a smarter gateway would send after mapping.

**Unknown AVL parameters**
The task says "unknown parameters may be ignored or stored as-is — your decision". Unknown parameters are silently ignored. Storing them would require a JSONB column or a separate key-value table, adding schema complexity with no benefit for the defined query patterns. This decision is documented here rather than buried in code.

**Duplicate record handling**
Duplicates are detected by `(vehicle_id, recorded_at)` unique constraint. Inserts use `INSERT ... ON CONFLICT DO NOTHING` so duplicate records are silently skipped without failing the request. This is the correct production approach — a single failed insert should never block an entire batch.

**Timestamp precision**
The device sends timestamps as Unix epoch floats (e.g. `1781849860.548`). These are stored as `TIMESTAMP(0)` — second-level precision. Sub-second precision is intentionally discarded because FMC650 devices do not transmit more than one record per second per vehicle, making second-level precision sufficient for deduplication. Storing to microsecond precision would introduce float rounding risks with no practical benefit.

**Distance and fuel calculation**
Both `totalOdometer` and `engineTotalFuelUsed` are lifetime cumulative counters. Reported values are calculated as `last − first` within the requested time range, not a sum of deltas. This is intentional — if intermediate records are missing, the result is still correct as long as the first and last readings in the range are present.

**Schema design for big data**
The `telemetry_record` table is designed for a high-volume append workload. A composite index on `(vehicle_id, recorded_at)` directly covers the reporting query access pattern. The same columns carry a unique constraint for deduplication. PostgreSQL was chosen over MySQL for its superior range partitioning support and BRIN index capabilities, which would be the natural next step for a production deployment with billions of rows.

**`recordCount` in report response**
The response includes `recordCount` alongside the required fields. Distance and fuel are `last − first` on cumulative counters, so a result of `distanceKm: 0` is ambiguous — it could mean the vehicle did not move, or it could mean only one record exists and no delta could be calculated. `recordCount` lets the caller distinguish these cases without a second request.

---

## API Documentation

Base URL: `http://localhost:8080`

All endpoints accept and return `application/json`. No authentication required.

---

### POST `/api/ingest`

Ingests a batch of telemetry records from a device.

#### Payload format

All parameters including GNSS fields are in a single flat `io` object per record. The API accepts numeric AVL IDs and named equivalents interchangeably — both styles can be mixed freely within the same request.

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

#### `io` parameter reference

| Named key | AVL ID | Required | Unit / values |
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
