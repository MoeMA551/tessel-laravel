# Tessel (Laravel version)

Attendance and leave approvals for shift teams, with a **Laravel (PHP)** back end and a **React** front end. This is a second version of [Tessel](https://github.com/MoeMA551/tessel) (built with Java and Spring Boot), made to learn and compare the two stacks.

- **Product design:** Thales Felini — [Tessel case study](https://thalesfelini.com/tessel)
- **Engineering:** Moe Myint Aung

> Status: **Sprint 0 — skeleton online.** React, Laravel and PostgreSQL talk to each other, tests run on every pull request, and the app deploys as one Docker image.

## Stack

| Part | Tools |
| --- | --- |
| Back end | PHP 8.4, Laravel 13, Sanctum (for login in Sprint 1) |
| Database | PostgreSQL 16, Laravel migrations |
| Front end | React, TypeScript, Vite, MUI |
| Tests | PHPUnit (Laravel feature tests), Vitest, Testing Library |
| Delivery | Docker (Apache + PHP), GitHub Actions, Render |

## First-time setup

The Laravel app itself is created on your machine by the official installer, inside Docker, so you don't need PHP installed. Open the Docker app, then:

```bash
sh setup-backend.sh
```

It creates `backend/` (Laravel 13), turns on API routes, and copies Tessel's own files from `laravel-overlay/` into it. Commit everything it creates (`backend/` includes its own `.gitignore`, so `vendor/` and `.env` stay out of Git). After that, you can delete `laravel-overlay/`.

## Run it locally

**Everything in Docker (easiest):**

```bash
docker compose up --build
```

Open http://localhost:8080. The status card should say **API: up** and **Database: up**.

**For coding (hot reload):**

```bash
docker compose up db                        # 1. database only
cd backend && php artisan serve             # 2. API on :8000 (needs PHP 8.3+ and the pdo_pgsql extension)
cd frontend && npm install && npm run dev   # 3. React on :5173, /api is forwarded to :8000
```

For step 2, set the database in `backend/.env`: `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=tessel`, `DB_USERNAME=tessel`, `DB_PASSWORD=tessel`.

## Tests

```bash
cd backend && php artisan test   # Laravel feature tests
cd frontend && npm test          # React tests
```

No PHP on your machine? Run the back-end tests in Docker:

```bash
docker run --rm -v "$PWD/backend":/app -w /app composer:2 php artisan test
```

GitHub Actions runs all of them against PostgreSQL, plus lint and a production build, on every pull request.

## Deploy (Render)

1. Push this repo to GitHub.
2. Make an app key (once):
   ```bash
   docker run --rm -v "$PWD/backend":/app -w /app composer:2 php artisan key:generate --show
   ```
3. In Render: **New → Blueprint**, pick the repo. `render.yaml` creates the web service and the database; paste the key when Render asks for `APP_KEY`.
4. When the deploy finishes, open the service URL: the status card should show both checks as up.

## How it fits together

- Apache serves Laravel's `public/` folder. `/api/...` goes to Laravel's API routes; every other path returns the React app (`routes/web.php`).
- On start, the container caches the config, runs the migrations, then starts Apache on `$PORT` (`docker/start.sh`).

## API

| Method | Path | Returns |
| --- | --- | --- |
| GET | `/api/health` | `200 {status: "ok", database: "up", time}`, or `503` with `database: "down"` |

## Project layout

```
backend/            Laravel app (created by setup-backend.sh)
laravel-overlay/    Tessel's files that the setup copies into backend/
frontend/           React app (Vite)
docker/start.sh     container start script
Dockerfile          builds React + PHP packages, runs Apache with PHP
docker-compose.yml, render.yaml, .github/workflows/ci.yml
```

## Next

Sprint 1: login with two roles (employee, manager) using Sanctum, and made-up seed data.
