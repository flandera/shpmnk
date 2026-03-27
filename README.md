# SHPMNK Packaging Calculation API

Headless Symfony API for packaging box calculations.

## Tech Stack

- Symfony `6.4` LTS
- PHP `8.4+`
- Docker (`php:8.4-apache` + MariaDB `11.4`)

## API Endpoints

- `POST /api/packaging/calculate` - returns the smallest single box that can fit all products.

`/api/packaging/calculate` uses a backup strategy:
- primary: remote Janedbal API,
- fallback: in-process `dvdoug/boxpacker` when remote API is unreachable or fails.

`source` values for `/api/packaging/calculate`:
- `cache` - result served from local cache,
- `remote` - calculated via primary Janedbal API,
- `fallback` - calculated by local `dvdoug/boxpacker` fallback.

## Environment

Set the following in `.env`/`.env.local`:

- `BINPACKING_API_BASE_URL` - calculation provider URL (`https://binpacking.janedbal.cz`)
- `APP_PACKING_CONTAINERS` - backend list of candidate boxes as JSON

Default container configuration format:

```json
[
  { "id": "small", "width": 300, "height": 200, "length": 150, "maxWeight": 5000 },
  { "id": "medium", "width": 450, "height": 300, "length": 250, "maxWeight": 10000 }
]
```
## How to run

### 1) First-time initialization

```bash
# Build images
docker compose build --no-cache

# Start containers in background
docker compose up -d

# Install PHP dependencies inside app container
docker compose exec app composer install
```

### 2) Environment setup

```bash
# Copy environment template if needed
cp .env.example .env
```

Set at least:

- `DATABASE_URL` (default already points to Docker MariaDB service)

### 3) Database initialization (if using Doctrine ORM/Migrations)

```bash
# Create DB (safe to run repeatedly)
docker compose exec app php bin/console doctrine:database:create --if-not-exists

# Run migrations
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

### 4) Run quality checks inside Docker

```bash
docker compose exec app composer phpstan
docker compose exec app composer phpcs
docker compose exec app composer phpcbf
docker compose exec app composer phpunit
```

Application URL: `http://localhost:8080`