# RiskExchange — Corporate Insurance & Risk Management Platform

A decoupled, containerized microservices portfolio application extracted and re-engineered for **Insured Party**, **Policy**, and **Claim** lifecycle management, paired with an independent **Admin Governance** console.

> **Portfolio Note:** This repository is a sanitized, public-safe extraction showcasing the core insurance domain architecture—migrated from legacy server-rendered Blade/Livewire views into standalone **Vue 3 SPAs** backed by a **Laravel 12 REST API**. All company names, policies, claims, and credentials are 100% synthetic demo data.

---

## Microservices Architecture

```mermaid
flowchart LR
    Browser["User / Admin Browser"] -->|:8090| GW["Nginx API & SPA Gateway"]
    Browser -->|:8091| GW
    Browser -->|:8092| GW

    GW -->|/ (Client SPA)| APP["apps/app (Vue 3 + Vite + Pinia)"]
    GW -->|/ (Admin SPA)| ADMIN["apps/admin (Vue 3 + Vite + Pinia)"]
    GW -->|/api/v1/* (FastCGI)| API["apps/api (Laravel 12 + Sanctum)"]

    APP -.->|HTTPS / REST JSON + Bearer Token| GW
    ADMIN -.->|HTTPS / REST JSON + Bearer Token| GW

    API --> PG[("PostgreSQL 16")]
    API --> RD[("Redis 7")]
```

| Service | Stack | Container | Default URL |
| --- | --- | --- | --- |
| **Client Workspace** (`apps/app`) | Vue 3, Vite, Pinia, Vue Router, Dashmix Bootstrap 5 | `rx-app` | `http://localhost:8090` |
| **Admin Console** (`apps/admin`) | Vue 3, Vite, Pinia, Vue Router, Dashmix Bootstrap 5 | `rx-admin` | `http://localhost:8091` |
| **REST API** (`apps/api`) | Laravel 12, PHP 8.3-FPM, Sanctum, Hashids | `rx-api` | `http://localhost:8092/api/v1` |
| **Gateway** | Nginx Alpine | `rx-gateway` | `8090`, `8091`, `8092` |
| **Database & Cache** | PostgreSQL 16 + Redis 7 | `rx-postgres`, `rx-redis` | `5438`, `6388` |

---

## Core Domain Modules

1. **Insured Party Management (`apps/app` + `apps/api`)**
   - Multi-tier corporate hierarchy: **Holdings &rarr; Groups &rarr; Insured Parties**.
   - Role-based team access management (`Owner`, `Admin`, `Member`, `Partner`).
   - KYC / corporate verification submission workflow with real-time trust badges.
2. **Policy Management (`apps/app` + `apps/api`)**
   - Executive KPI tiles: **Active Policies**, **Total Premiums (USD Eq.)**, **Due for Renewal (60 days)**, and **Total Value at Risk (VAR)**.
   - Co-insurer / underwriter share allocations (`Lead` & `Co-Insurer`).
   - Premium installment schedules, insured asset declarations, policy renewal cloning, and activity comments.
3. **Claim Management (`apps/app` + `apps/api`)**
   - KPI summary tiles for Open Claims and First Notice of Loss (FNOL) notifications.
   - Policy-linked claim registration with automatic insured party & currency inheritance.
   - **Reserve & Settlement Ledger** tracking initial reserves, adjustments, partial payments, and final settlements.
4. **Platform Admin Panel (`apps/admin` + `apps/api`)**
   - Frontend-only Vue 3 SPA communicating strictly with `/api/v1/admin/*` (protected by `auth:sanctum` + `EnsureAdminRole`).
   - Insured Party verification approval/rejection queue with live pending count badges.
   - Master reference management (Insurance Type Groups, Insurance Types, Causes of Loss, Currencies & FX rates).
   - Active/Inactive user lifecycle management.

---

## Quick Start (Docker Compose)

1. **Configure environment files:**
   ```bash
   cp .env.example .env
   cp apps/api/.env.example apps/api/.env
   cp apps/app/.env.example apps/app/.env
   cp apps/admin/.env.example apps/admin/.env
   ```

2. **Build and start all microservices:**
   ```bash
   docker compose up -d --build
   ```

3. **Initialize application key, database schema, and synthetic demo data:**
   ```bash
   docker compose exec api php artisan key:generate --force
   docker compose exec api php artisan migrate:fresh --seed --force
   ```

4. **Open in your browser:**
   - Client App: `http://localhost:8090`
   - Admin Panel: `http://localhost:8091`
   - API Health Check: `http://localhost:8092/api/v1/health`

---

## API Surface

The Laravel service is a **headless JSON API**: only `/api/v1/*` (plus the `/up`
health probe) answers directly, while every browser-facing screen belongs to the
two Vue SPAs.

| Request | Response |
| --- | --- |
| `GET /` on the API host | `302` → `{FRONTEND_URL}/login` (client login screen) |
| `GET /api/v1/health` | `200` JSON health payload |
| `GET /api/v1/<resource>` | JSON API response |

Visiting the API host root therefore lands on the client login page instead of a
framework page. The redirect target comes from `FRONTEND_URL`, which is read from
`apps/api/.env` (mirrored there from `./.env` by `deploy.sh`) and defaults to
`http://localhost:8090`; set `FRONTEND_URL=https://arx.kusumah.my.id` in
production. The route is registered in `apps/api/bootstrap/app.php` outside the
`web` middleware group, so it keeps redirecting even when the database or session
store is unavailable.

---

## One-Command Deployment (`deploy.sh`)

`deploy.sh` wraps the whole Docker Compose deployment into a single idempotent
runner. It bootstraps the missing `.env` files, builds the API + both SPA images,
starts the stack, waits for PostgreSQL and PHP-FPM, generates `APP_KEY`, runs
migrations (seeding the demo data on a brand-new database), warms the Laravel
caches, then verifies every public endpoint before printing the access URLs.

```bash
./deploy.sh                     # build, start, migrate, verify (safe to re-run)
./deploy.sh --no-build          # restart the existing images without rebuilding
./deploy.sh --fresh             # DESTRUCTIVE: migrate:fresh --seed (resets demo data)
./deploy.sh --seed              # run the seeder after migrating
./deploy.sh status              # container state + endpoint health
./deploy.sh logs api            # follow container logs (api, app, admin, gateway, ...)
./deploy.sh down                # stop the stack
./deploy.sh down --volumes      # stop the stack and delete the database volume
```

| Flag | Effect |
| --- | --- |
| `--build` / `--no-build` | Rebuild the images (default) or reuse the ones on the host |
| `--seed` | Run `php artisan db:seed` after migrating |
| `--fresh` | Run `php artisan migrate:fresh --seed` (drops all data) |
| `--no-optimize` | Skip Artisan's config/route/view caching step |
| `--api-url <url>` | Rebuild both SPAs with `VITE_API_BASE_URL=<url>` (e.g. a public API host) |
| `--volumes` | Only with `down`: removes the `rx-pg-data` and `api-vendor` volumes |

Ports, database credentials, `FRONTEND_URL` and the readiness timeout are read
from `./.env` (`APP_PORT`, `ADMIN_PORT`, `API_PORT`, `POSTGRES_*`,
`FRONTEND_URL`); override per-run with e.g. `DEPLOY_TIMEOUT=300 ./deploy.sh` on a
slow CI runner. The script exits non-zero if a container, migration or endpoint
check fails, so it can be used directly as a CI/CD deployment step.

---

## Demo Credentials

Both login pages include one-click demo fill buttons, or you can sign in manually:

| Role | Email | Password | Portal |
| --- | --- | --- | --- |
| **Client Risk Manager** | `demo@riskexchange.demo` | `Password123!` | `http://localhost:8090` |
| **Broker Account Exec** | `broker@riskexchange.demo` | `Password123!` | `http://localhost:8090` |
| **Platform Admin** | `admin@riskexchange.demo` | `Password123!` | `http://localhost:8091` |

---

## Running Backend Tests

Feature tests run in-memory via SQLite (`phpunit.xml`) without modifying your seeded PostgreSQL database:

```bash
docker compose exec api php artisan test
```
