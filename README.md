## Poojara Backend (Laravel + Postgres Multi‑Tenant + Redis)

### Stack
- Laravel 13 / PHP 8.3
- PostgreSQL 16 (multi-tenant via schemas: `tenant_{id}`)
- Redis 7 (cache + queue)
- Nginx + PHP-FPM (Docker)

---

## Run with Docker

### Prerequisites
- Docker Desktop (with Compose)

### Start containers
```bash
docker compose up -d --build
```

App:
- `http://localhost:8000`

---

## First-time Setup (DB + Seed)

### Run migrations (public schema)
```bash
docker compose exec php php artisan migrate
```

### Seed roles + admin user
```bash
docker compose exec php php artisan db:seed
```

Seeded admin:
- Email: `admin@example.com`
- Password: `Admin@1234`

---

## Queue Worker

The repo includes a `queue` service (Redis-backed).

### Start worker
```bash
docker compose up -d queue
docker compose logs -f queue
```

Manual alternative:
```bash
docker compose exec php php artisan queue:work redis
```

---

## API (V1)

Base prefix: `/api/v1`

### Auth
- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout` (auth)
- `GET  /api/v1/auth/me` (auth)

### Admin (auth + role:admin)
- `GET   /api/v1/admin/merchants`
- `PATCH /api/v1/admin/merchants/{merchant}/approve` (provisions tenant schema + tables)
- `PATCH /api/v1/admin/merchants/{merchant}/reject`
- `GET   /api/v1/admin/orders`
- `GET   /api/v1/admin/orders/{orderId}?schema_name=tenant_1`

### Merchant (auth + role:merchant + tenant middleware)
- `GET    /api/v1/merchant/products`
- `POST   /api/v1/merchant/products`
- `GET    /api/v1/merchant/products/{product}`
- `POST   /api/v1/merchant/products/{product}` (multipart update via `_method=PUT`)
- `DELETE /api/v1/merchant/products/{product}`
- `PATCH  /api/v1/merchant/products/{product}/stock`
- `POST   /api/v1/merchant/products/import`

### Public Products (no auth)
- `GET /api/v1/products`
- `GET /api/v1/products/{product}?schema_name=tenant_1`

---

## Tenancy (IMPORTANT)

This project uses **PostgreSQL schemas per merchant**:
- Public tables live in the `public` schema (example: `public.users`)
- Tenant schema name is `tenant_{tenant_id}` (example: `tenant_1`)

Tenant tables (products/orders/etc.) are created when a merchant is approved:
- `PATCH /api/v1/admin/merchants/{id}/approve`
- Internally calls `TenantManager::createSchema()` which runs migrations in `database/migrations/tenant/`

### If merchant is already approved but tenant tables are missing
Provision schema/tables manually:

```bash
docker compose exec php php artisan tinker
```

In Tinker:
```php
$tenant = \App\Models\Tenant::find(1);
app(\App\Services\TenantManager::class)->createSchema($tenant);
```

Verify tables exist:
```bash
docker compose exec postgres psql -U saas_user -d saas_commerce -c "\dt tenant_1.*"
```

---

## Redis (Required)

Merchant product listing uses cache tags (`Cache::tags(...)`) so Redis is required.

If you see Redis-related errors locally, always run Artisan inside Docker:
```bash
docker compose exec php php artisan optimize:clear
docker compose exec php php artisan cache:clear
```

---

## Common Errors

### `relation "users" does not exist`
You didn’t run migrations:
```bash
docker compose exec php php artisan migrate
docker compose exec php php artisan db:seed
```

### `relation "tenant_1.products" does not exist`
Tenant schema exists but tenant tables are missing.
Fix by approving merchant (best) or running `TenantManager::createSchema()` via tinker (see Tenancy section).

### `Class "Redis" not found`
You ran Artisan on Windows/WAMP without the PHP redis extension.
Use Docker commands (`docker compose exec php ...`) or enable the redis extension locally.

---

## Useful Commands
```bash
docker compose ps
docker compose logs -f php
docker compose logs -f nginx
docker compose exec php php artisan optimize:clear
docker compose exec php php artisan config:clear
docker compose exec php php artisan route:list
```
