# Laravel Task API

A production-ready RESTful Task Management API built with **Laravel 11** and **Sanctum** token authentication.

## Features

- **Token-based Auth** — register, login, logout via Laravel Sanctum
- **Full CRUD** — create, list, update, delete tasks
- **Filtering & Sorting** — filter by `status` / `priority`, sort by `due_date` or `created_at`
- **Bulk Operations** — mark multiple tasks complete or delete them in one request
- **Ownership enforcement** — users can only access their own tasks (Policy-based authorization)
- **Soft Deletes** — deleted tasks are recoverable from the database
- **Validation** — all inputs validated via Form Requests with clear error messages
- **Feature Tests** — PHPUnit test suite covering auth, CRUD, and access control

## Tech Stack

| Layer       | Technology              |
|-------------|-------------------------|
| Framework   | Laravel 11              |
| Auth        | Laravel Sanctum         |
| Database    | MySQL 8                 |
| Testing     | PHPUnit                 |
| Container   | Docker + Docker Compose |

## Quick Start

```bash
# Clone and install
git clone https://github.com/takuyahoritacromtech/laravel-task-api.git
cd laravel-task-api

# Copy env and set your DB credentials
cp .env.example .env

# Run with Docker (no local PHP/Composer needed)
docker compose up -d
docker compose exec app php artisan migrate --seed

# Or run locally
composer install
php artisan migrate --seed
php artisan serve
```

## API Reference

All endpoints return JSON. Protected routes require the header:
```
Authorization: Bearer <token>
```

### Auth

| Method | Endpoint             | Description              |
|--------|----------------------|--------------------------|
| POST   | `/api/auth/register` | Register & get token     |
| POST   | `/api/auth/login`    | Login & get token        |
| POST   | `/api/auth/logout`   | Revoke current token     |

#### Register
```http
POST /api/auth/register
Content-Type: application/json

{
  "name": "Takuya",
  "email": "takuya@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```
Response `201`:
```json
{
  "user":  { "id": 1, "name": "Takuya", "email": "takuya@example.com" },
  "token": "1|abc123..."
}
```

### Tasks

| Method | Endpoint                       | Description               |
|--------|--------------------------------|---------------------------|
| GET    | `/api/tasks`                   | List tasks (paginated)    |
| POST   | `/api/tasks`                   | Create a task             |
| GET    | `/api/tasks/{id}`              | Get a single task         |
| PATCH  | `/api/tasks/{id}`              | Update a task             |
| DELETE | `/api/tasks/{id}`              | Delete a task             |
| PATCH  | `/api/tasks/bulk/complete`     | Bulk complete             |
| DELETE | `/api/tasks/bulk/destroy`      | Bulk delete               |

#### Create Task
```http
POST /api/tasks
Authorization: Bearer <token>
Content-Type: application/json

{
  "title":       "Write project proposal",
  "description": "Draft and send by Friday",
  "priority":    "high",
  "due_date":    "2025-02-01"
}
```
Response `201`:
```json
{
  "data": {
    "id":          1,
    "title":       "Write project proposal",
    "description": "Draft and send by Friday",
    "status":      "pending",
    "priority":    "high",
    "due_date":    "2025-02-01",
    "is_overdue":  false,
    "created_at":  "2025-01-20T10:00:00+00:00",
    "updated_at":  "2025-01-20T10:00:00+00:00"
  }
}
```

#### List Tasks (with filters)
```http
GET /api/tasks?status=pending&priority=high&sort=due_date&order=asc
```

#### Bulk Complete
```http
PATCH /api/tasks/bulk/complete
Authorization: Bearer <token>
Content-Type: application/json

{ "ids": [1, 2, 3] }
```

### Task Fields

| Field         | Type     | Values                              |
|---------------|----------|-------------------------------------|
| `title`       | string   | max 200 chars                       |
| `description` | string?  | max 2000 chars                      |
| `status`      | string   | `pending` `in_progress` `completed` |
| `priority`    | string   | `low` `medium` `high`               |
| `due_date`    | date?    | YYYY-MM-DD                          |

## Project Structure

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php   # Register / Login / Logout
│   │   └── TaskController.php   # Full CRUD + bulk ops
│   ├── Requests/                # Validation (Form Requests)
│   └── Resources/
│       └── TaskResource.php     # Consistent JSON output
├── Models/
│   └── Task.php                 # Eloquent model + constants
└── Policies/
    └── TaskPolicy.php           # Ownership enforcement
database/
└── migrations/                  # Schema with composite index
tests/
└── Feature/TaskApiTest.php      # 8 feature tests
```

## Running Tests

```bash
php artisan test
# or
./vendor/bin/phpunit
```

## License

MIT
