# Packaging Calculation API

## Purpose

This microservice receives a list of products and returns the smallest configured box that can pack all products into a single packaging box.

It integrates with calculation provider:

- `POST https://binpacking.janedbal.cz/api/v1/pack`

## Packaging input endpoint

`POST /api/packaging/calculate`

### Request body

```json
{
  "products": [
    { "width": 100, "height": 50, "length": 50, "weight": 200 },
    { "width": 80, "height": 60, "length": 40, "weight": 150 }
  ]
}
```

Rules:

- all fields are required,
- all values must be positive integers,
- products can be rotated in any direction.

### Response body

When a single box is found:

```json
{
  "status": "ok",
  "box": {
    "id": "small",
    "width": 300,
    "height": 200,
    "length": 150,
    "maxWeight": 5000
  },
  "cacheHit": false
}
```

When no single box can fit all products:

```json
{
  "status": "no_single_box_found",
  "box": null,
  "cacheHit": false
}
```

Validation failure:

```json
{
  "status": "error",
  "error": "Field \"products\" must be a non-empty array."
}
```

## Selection algorithm

1. Load configured container list (`APP_PACKING_CONTAINERS`).
2. Call calculation API once with all containers.
3. From provider `packedContainers`, keep only containers where the packed `items` count equals input product count (i.e. all items packed into a single container).
4. Choose the container with the highest provider `volumeUtilization`.
   - If utilization is missing or tied, fall back to the smaller configured container (volume ascending, then `maxWeight` ascending).
5. If none fit, return `no_single_box_found`.

This guarantees "single-box output" and never returns multi-box output.

## Caching

To reduce calculation API requests and protect against provider limits, results are cached in:

- `packing_cache_key` (indexed hash and result payload)
- `packing_cache_item` (combination rows: product signature + quantity)
- `packing_product_signature` (deduplicated dimensions + weight signatures)

Cache key is a canonical SHA-256 hash of:

- normalized grouped packaging-input products list (with quantity),
- normalized configured containers.

Product normalization for hashing:

- dimensions are sorted per item (`min,mid,max`) to treat rotations as equivalent,
- grouped by identical dimensions + weight with `quantity`,
- groups are sorted before hashing.

On cache hit, calculation API is not called.

### Hit tracking and cleanup

- each cache hit increments `packing_cache_key.hit_count`
- each cache hit updates `packing_cache_key.last_hit_at`
- cleanup command:

```bash
php bin/console app:packing-cache:cleanup --cold-days=30 --hot-days=180 --hot-threshold=10
```

Rules:

- entries with `hit_count < hot-threshold` expire after `cold-days`
- entries with `hit_count >= hot-threshold` expire after `hot-days`

## Configuration

Add to `.env.local`:

```dotenv
BINPACKING_API_BASE_URL=https://binpacking.janedbal.cz
APP_PACKING_CONTAINERS='[{"id":"small","width":300,"height":200,"length":150,"maxWeight":5000},{"id":"medium","width":450,"height":300,"length":250,"maxWeight":10000},{"id":"large","width":600,"height":400,"length":350,"maxWeight":20000}]'
```

## Database migration

Run migrations to create cache table:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

## Running checks in Docker container

If you run the app via Docker Compose, execute quality gates inside the `app` container:

```bash
# Static analysis
docker compose exec app composer phpstan

# Coding standard checks / auto-fix
docker compose exec app composer phpcs
docker compose exec app composer phpcbf

# Test suite
docker compose exec app composer phpunit
```

Optional convenience command to run all required checks in one go:

```bash
docker compose exec app sh -lc "composer phpstan && composer phpcs && composer phpunit"
```
