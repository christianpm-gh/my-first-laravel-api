# my-first-laravel-api

Demo Users API built with Laravel, using a private JSON file as storage for local development.

- CRUD endpoints under `/api/backend`
- JSON persistence under `storage/app/private/users.json` (via a dedicated `private` disk)
- Safe responses (no password/remember_token)
- Postman collection included

## Quickstart

Requirements: PHP 8.2+, Composer, Node.js (optional for Vite).

Install dependencies:

```bash
composer install
```

Run the dev server (default http://localhost:8000):

```bash
php artisan serve
```

Reset local data (users.json):

```bash
# empty
php artisan users:reset
# seed demo users
php artisan users:reset --seed
```

## Endpoints

Base URL: `http://localhost:8000`

- GET `/api/backend` — list users
- GET `/api/backend/{id}` — user by id
- POST `/api/backend` — create user
- PUT `/api/backend/{id}` — update user
- DELETE `/api/backend/{id}` — delete user

### JSON payloads

Create (required: name, email, password):
```json
{
  "name": "Eve",
  "email": "eve@example.com",
  "password": "secret123"
}
```

Update (optional fields — validated):
```json
{
  "name": "Eve Updated",
  "email": "eve.updated@example.com",
  "password": "newpass123",
  "email_verified_at": "2025-09-28T12:00:00Z",
  "remember_token": null
}
```

## cURL examples

```bash
# list
curl -s http://localhost:8000/api/backend

# get by id
curl -s http://localhost:8000/api/backend/1

# create
curl -s -X POST http://localhost:8000/api/backend \
  -H "Content-Type: application/json" \
  -d '{"name":"Eve","email":"eve@example.com","password":"secret123"}'

# update
curl -s -X PUT http://localhost:8000/api/backend/1 \
  -H "Content-Type: application/json" \
  -d '{"name":"Alice Updated"}'

# delete
curl -s -X DELETE http://localhost:8000/api/backend/1
```

## Postman

Collection: `postman/backend-collection.postman_collection.json`.
- Import the collection (and optional environment).
- Base URL variable: `http://localhost:8000`.

## Privacy & local data

- `.env` is not tracked by Git.
- `storage/app/private/users.json` is ignored.
- Do not commit tokens or secrets.

## Notes

For production, replace the JSON storage with Eloquent + a database and move validation to Form Requests. Add tests (Pest) and CI as needed.
