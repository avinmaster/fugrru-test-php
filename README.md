# Task Manager API

[![Tests](https://github.com/avinmaster/fugrru-test-php/actions/workflows/tests.yml/badge.svg)](https://github.com/avinmaster/fugrru-test-php/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

A REST API for managing a personal task list, built with Laravel 12 and MySQL.

This is a test assignment for the [fugr-ru/php](https://github.com/fugr-ru/php) PHP developer
position. The brief asked for CRUD over a `Task` resource (title, description, due date, status,
priority, category) with search, sorting, pagination, Swagger documentation, and a Docker setup.

## Functionality overview

A `Task` has:

| Field         | Type                                 | Notes                                  |
|---------------|--------------------------------------|-----------------------------------------|
| `id`          | integer                              | Auto-increment primary key              |
| `title`       | string, max 255                      | Required                                |
| `description` | text                                 | Optional, unrestricted length           |
| `due_date`    | datetime                             | Optional                                |
| `status`      | enum: `pending`, `completed`         | Defaults to `pending`                   |
| `priority`    | enum: `low`, `medium`, `high`        | Defaults to `medium`                    |
| `category`    | string, max 255                      | Free text, e.g. "Work", "Home", "Personal" |
| `create_date` | datetime, read-only                  | Set by the server on creation           |
| `updated_at`  | datetime, read-only                  | Set by the server on every update       |

Endpoints, all under `/api`:

| Method | Endpoint          | Description                                              |
|--------|-------------------|------------------------------------------------------------|
| POST   | `/tasks`          | Create a task                                             |
| GET    | `/tasks`          | Paginated list, supports `search`, `sort`, `order`, `per_page` |
| GET    | `/tasks/{id}`     | Get a single task                                          |
| PUT    | `/tasks/{id}`     | Update a task (any subset of fields)                        |
| DELETE | `/tasks/{id}`     | Delete a task                                               |

`GET /tasks` query parameters:

- `search` — matches against `title` (case-insensitive substring).
- `sort` — `due_date` or `created_at` (default `created_at`).
- `order` — `asc` or `desc` (default `desc`).
- `per_page` — page size, 1–100 (default 15).
- `page` — page number.

Full interactive documentation (OpenAPI/Swagger) is served at **`/api/documentation`** once the
app is running.

### Design notes on the assignment's example payloads

The assignment's example JSON uses Russian free-text values for `status` (`"не выполнена"` /
`"выполнена"`) and `priority` (`"низкий"` / `"средний"` / `"высокий"`), and has the client send a
`create_date` on creation. This API:

- Validates `status` and `priority` against fixed enums (`pending`/`completed`,
  `low`/`medium`/`high`) rather than accepting arbitrary strings, so bad values are rejected with
  a 422 — but it accepts **both** the assignment's Russian labels and the canonical English values
  as input (case-insensitive), normalizing either to the English enum before it's stored. See
  `TaskStatus::fromLabel()` / `TaskPriority::fromLabel()` and
  `app/Http/Requests/Concerns/NormalizesTaskEnums.php`. Responses always use the English enum
  value for consistency.
- Generates `create_date` (`created_at`) on the server; it is not accepted as client input.
- Treats `PUT /tasks/{id}` as a partial update (only supplied fields are changed), matching the
  assignment's own update example, which sends a subset of fields.

These are standard REST/data-integrity practices and are reflected consistently in the
validation rules, tests, and Swagger schema (each `status`/`priority` field documents the
accepted Russian aliases).

## Requirements

- Docker and Docker Compose (recommended — see Quick start), **or**
- PHP 8.4, Composer, and a MySQL 8 server for running without Docker.

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

This builds the app image, starts MySQL, waits for it to become healthy, runs migrations, and
generates the Swagger docs automatically (see `docker/entrypoint.sh`). The API is then available
at `http://localhost:8088` (change `APP_PORT` in `.env` if that port is taken).

- API base URL: `http://localhost:8088/api/tasks`
- Swagger UI: `http://localhost:8088/api/documentation`
- MySQL is also published on the host at `DB_FORWARD_PORT` (default `3310`) if you want to
  connect with a local client.

To run the test suite inside the running container:

```bash
docker compose exec app php artisan test
```

Tear down:

```bash
docker compose down          # keep data
docker compose down -v       # also remove the MySQL volume
```

## Local setup (without Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and point `DB_*` at a MySQL instance you control (set `DB_HOST=127.0.0.1`, create the
database named in `DB_DATABASE`), then:

```bash
php artisan migrate
php artisan l5-swagger:generate
php artisan serve
```

## Testing

Automated tests use [Pest](https://pestphp.com) (a PHPUnit-based framework) with Laravel's HTTP
testing helpers. They live in `tests/Feature/TaskApiTest.php` and exercise the API the same way a
real client would — issuing actual HTTP requests through the Laravel kernel and asserting on the
JSON responses and database state — rather than testing controllers or the model in isolation.

Coverage includes: creating a task (with and without optional fields), validation failures
(missing title, invalid enum values), accepting the assignment's Russian `status`/`priority`
labels on both create and update (and still rejecting an unrecognized Russian value), paginated
listing with correct `meta`, search by title, sorting by due date, 404 handling for a missing
task, partial updates (verifying untouched fields are preserved), rejecting an update that would
blank a required field, and deletion.

Tests run against an **in-memory SQLite database** (`phpunit.xml`), not MySQL — this keeps the
suite fast (the full run takes well under a second) and hermetic (no external service needed),
while the application itself runs on MySQL in dev/Docker/production. Since the tests exercise
Eloquent, validation, and JSON serialization rather than any MySQL-specific SQL, this doesn't lose
meaningful coverage.

Run the suite:

```bash
php artisan test
# or, equivalently:
./vendor/bin/pest
```

A GitHub Actions workflow (`.github/workflows/tests.yml`) runs the same suite on every push and
pull request against `main`.

Manual/exploratory testing during development was done via `curl` against the running Docker
stack (create → list → search → sort → update → delete → verify 404s and validation errors) and
by browsing the generated Swagger UI at `/api/documentation`, which lets you execute each endpoint
directly from the browser.

## Project structure

- `app/Models/Task.php` — Eloquent model, casts `status`/`priority` to PHP enums.
- `app/Enums/` — `TaskStatus`, `TaskPriority` backed enums, each with a `fromLabel()` that maps
  both the canonical English value and the assignment's Russian label to the same case.
- `app/Http/Requests/` — `StoreTaskRequest`, `UpdateTaskRequest` (validation); both use
  `Concerns\NormalizesTaskEnums` to run `status`/`priority` through `fromLabel()` before
  validation.
- `app/Http/Resources/TaskResource.php` — JSON response shape.
- `app/Http/Controllers/Api/TaskController.php` — CRUD actions + Swagger (`zircote/swagger-php`
  attributes) for each endpoint.
- `app/Http/Middleware/ForceJsonResponse.php` — forces JSON error responses (validation, 404) on
  `/api/*` regardless of the client's `Accept` header, since this is a JSON-only API.
- `routes/api.php` — `Route::apiResource('tasks', TaskController::class)`.
- `database/migrations/`, `database/factories/TaskFactory.php`.
- `tests/Feature/TaskApiTest.php`.
- `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`.
