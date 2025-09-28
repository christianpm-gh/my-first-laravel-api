# Users API — Implementation Notes (End-to-End)

Date: 2025-09-27

This document covers the full path from exposing API routes to the latest changes implemented in this demo, including the controller, persistence strategy, Postman artifacts, and practical usage.

## 1) API routes inclusion

Laravel auto-loads `routes/api.php` via the RouteServiceProvider. No extra wiring is required. We added the CRUD route definitions there.

File: `routes/api.php`

-   GET `/api/backend` → `BackendController@getAll`
-   GET `/api/backend/{id}` → `BackendController@get`
-   POST `/api/backend` → `BackendController@create`
-   PUT `/api/backend/{id}` → `BackendController@update`
-   DELETE `/api/backend/{id}` → `BackendController@delete`

Tip: You can confirm with `php artisan route:list`.

## 2) Controller implementation

File: `app/Http/Controllers/BackendController.php`

Highlights:

-   Technical English docblocks and inline comments.
-   Data persisted to a private JSON file: `storage/app/private/users.json` using Laravel's Storage facade.
-   Entity aligned with `App\Models\User` fields:
    -   Required/Stored: `id`, `name`, `email`, `email_verified_at` (nullable), `password` (hashed), `remember_token` (nullable), `created_at`, `updated_at`.
-   Sensitive fields (`password`, `remember_token`) are removed from responses (sanitized payloads).
-   Validation and rules:
    -   Create requires: `name` (non-empty), `email` (valid & unique), `password` (min 6).
    -   Update allows: `name`, `email`, `password`, `email_verified_at`, `remember_token` (with the same constraints). If `password` is provided, it is re-hashed.
-   Email uniqueness enforced on create and update (409 Conflict on duplicates).
-   ISO 8601 timestamps for `created_at` and `updated_at`.

Key methods:

-   `getAll()`, `get($id)`, `create(Request)`, `update($id, Request)`, `delete($id)`.
-   Internals: `sanitizeUser()`, `isEmailUnique()`, `loadUsers()`, `saveUsers()`.

## 3) Persistence strategy

-   Store path: `storage/app/private/users.json`.
-   Initial state: empty array `{}` (created automatically if missing).
-   Auto-increment ID: `max(existing_ids) + 1`.
-   Read/Write is wrapped with basic error handling to avoid 500s due to file issues during local development.

Note: This is a demo approach only. For production, use Eloquent and a real database.

## 4) Postman artifacts

-   Collection: `postman/backend-collection.postman_collection.json`
    -   Requests: Get All Users, Get User by ID, Create User, Update User, Delete User
    -   English descriptions and basic tests per request.
-   Environment: `postman/Local.postman_environment.json`
    -   Variables: `baseUrl` (default `http://localhost:8000`), `id`.

Import in Postman Desktop:

-   File → Import → select both JSON files.
-   Select the "Local" environment and run requests.

## 5) How to run locally

-   Start the dev server (default baseUrl: `http://localhost:8000`). If the port is busy, Laravel will pick another one and print it in the console.
-   Ensure `storage/app/private/` exists and is writable.
-   If you previously had a non-empty `users.json` and want a clean slate, delete it or replace it with `{}`. The controller recreates it if missing.

Example payloads:

-   Create

```json
{
    "name": "Eve",
    "email": "eve@example.com",
    "password": "secret123"
}
```

-   Update

```json
{
    "name": "Eve Updated",
    "email": "eve.updated@example.com"
}
```

## 6) HTTP responses and error codes

-   200 OK: Successful read/update/delete.
-   201 Created: Successful creation.
-   404 Not Found: User not found.
-   409 Conflict: Email already in use.
-   422 Unprocessable Entity: Validation failures (e.g., invalid email, short password, empty name).

## 7) Troubleshooting

-   500 errors when reading/writing file:
    -   Check permissions for `storage/app/private/`.
    -   If `users.json` is corrupted, delete it; a clean file will be created.
-   `php artisan serve` exits with code 1:
    -   Another PHP server may be running on the same port. Stop it or specify a port: `php artisan serve --port=8001`.
    -   Check PHP extensions and `.env` basics are in place.

## 8) Glossary (for trainees)

-   Storage Facade: Abstraction layer to interact with local/remote filesystems in Laravel. Docs: https://laravel.com/docs/filesystem
-   Hash Facade: Provides password hashing APIs (e.g., bcrypt/argon). Docs: https://laravel.com/docs/hashing
-   ISO 8601: An international standard for date/time formats (e.g., `2025-09-27T12:34:56Z`).
-   Sanitization: Removing or masking sensitive fields before returning responses.
-   Idempotent: Operation that can be performed multiple times without changing the result beyond the first time (e.g., GET). Non-idempotent operations include POST, PUT, DELETE.
-   4xx vs 5xx: Client vs server error classes. 422 is validation errors; 500 indicates an unexpected server-side error.

## 9) Utility Artisan command

We added a developer convenience command to manage the JSON store:

-   Reset to empty array:
    -   Command: `php artisan users:reset`
    -   Effect: writes `{}` to `storage/app/private/users.json`
-   Seed with demo users:
    -   Command: `php artisan users:reset --seed`
    -   Effect: writes a small set of users (name/email only) for quick testing

This helps keep local data consistent between test runs.

## 10) Next steps (recommended)

-   Migrate to Eloquent models and a relational database.
-   Add Request classes for validation.
-   Add feature tests with Pest.
-   Add pagination, filtering, and authentication (e.g., Sanctum).
