# Mini Order Management API

Laravel 10 REST API for authentication, product management, and order processing.

## Implemented Features

### Core Features
- API Authentication (register, login, logout) using Laravel Sanctum
- Product CRUD APIs
- Order placement APIs
- User-specific order listing and order detail APIs

### Business Logic
- Validates incoming payloads via Form Requests
- Checks product stock before placing order
- Uses transaction + row-level lock (`lockForUpdate`) for safe stock updates
- Deducts stock atomically
- Calculates total price and saves order items
- Returns JSON responses with proper status codes

### R&D Features (Implemented)
- Redis caching for products
- API rate limiting
- Queue-based order email processing
- Email notification after order creation
- Product search filters (`name`, `min_price`, `max_price`)

### Code Quality
- MVC architecture
- Service layer for order flow (`OrderService`)
- Eloquent relationships
- Form Requests for validation
- API Resources for response formatting
- Defensive error handling for failure scenarios

---

## Project Structure (Important Files)

- `app/Services/OrderService.php`  
  Handles complete order transaction flow.
- `app/Http/Controllers/Api/OrderController.php`  
  Uses `OrderService` and returns API responses.
- `app/Jobs/SendOrderConfirmationEmailJob.php`  
  Queue job to send order confirmation email.
- `app/Mail/OrderPlacedMail.php`  
  Mailable class.
- `resources/views/emails/order-placed.blade.php`  
  Order confirmation email template.
- `app/Providers/RouteServiceProvider.php`  
  Custom rate limiters.
- `docs/openapi.yaml`  
  OpenAPI/Swagger specification.
- `docs/postman/Mini-Order-Management.postman_collection.json`  
  Postman collection.

---

## 1) API Endpoint Index

Base URL: `http://127.0.0.1:8000/api`

### 1.1 Authentication APIs
1. `POST /auth/register` - Register a new user and return token
2. `POST /auth/login` - Login user and return token
3. `POST /auth/logout` - Logout current user (auth required)

### 1.2 Product APIs (auth required)
1. `POST /products` - Create product
2. `GET /products` - List products
3. `GET /products/{id}` - Get product details
4. `PUT /products/{id}` - Update product
5. `DELETE /products/{id}` - Delete product
6. `GET /products?name={keyword}&min_price={value}&max_price={value}` - Filter products

### 1.3 Order APIs (auth required)
1. `POST /orders` - Place order
2. `GET /orders` - List current user orders
3. `GET /orders/{id}` - Get single order details

Order create request example:

```json
{
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 1 }
  ]
}
```

---

## 2) Queue + Email Flow (Requested Explanation)

The queue email flow is:

1. API request hits `POST /api/orders`.
2. `OrderController@store` calls `OrderService::placeOrder`.
3. `OrderService` executes DB transaction, stock checks, stock deduction, and order/order_items creation.
4. After successful transaction, `OrderService` dispatches:
   - `SendOrderConfirmationEmailJob::dispatch($order->id)`
5. Queue worker (`php artisan queue:work`) picks the job.
6. Job loads order with user and items, then sends `OrderPlacedMail`.
7. User receives order confirmation email.

Files involved:
- `app/Http/Controllers/Api/OrderController.php`
- `app/Services/OrderService.php`
- `app/Jobs/SendOrderConfirmationEmailJob.php`
- `app/Mail/OrderPlacedMail.php`
- `resources/views/emails/order-placed.blade.php`

---

## 3) Setup (Local - Without Docker)

### Prerequisites
- PHP 8.1+
- Composer
- Node.js + npm
- MySQL
- Redis
- Mailpit (or any SMTP server)

### Installation
1. Install dependencies:
   - `composer install`
   - `npm install`
2. Copy env:
   - `cp .env.example .env`
3. Generate app key:
   - `php artisan key:generate`
4. Configure `.env` (DB, Redis, Queue, Mail).
5. Migrate and seed:
   - `php artisan migrate --seed`

### Run services
Use separate terminals:
- `php artisan serve`
- `php artisan queue:work`
- `unset CI && npm run dev` (optional for Vite frontend assets)

---

## 4) Docker Setup

Docker files added:
- `Dockerfile`
- `docker-compose.yml`
- `.docker/nginx/default.conf`
- `.dockerignore`

### Run with Docker
1. Build and start:
   - `docker compose up -d --build`
2. Install dependencies in container:
   - `docker compose exec app composer install`
3. Create env:
   - `cp .env.example .env`
4. Update `.env` for docker:
   - `DB_HOST=mysql`
   - `DB_PORT=3306`
   - `DB_DATABASE=order_management`
   - `DB_USERNAME=app_user`
   - `DB_PASSWORD=app_password`
   - `CACHE_DRIVER=redis`
   - `QUEUE_CONNECTION=redis`
   - `REDIS_HOST=redis`
   - `REDIS_PORT=6379`
   - `MAIL_HOST=mailpit`
   - `MAIL_PORT=1025`
5. Generate key:
   - `docker compose exec app php artisan key:generate`
6. Run migrations:
   - `docker compose exec app php artisan migrate --seed`

### Docker ports
- API: `http://127.0.0.1:8080`
- MySQL: `127.0.0.1:3307`
- Redis: `127.0.0.1:6380`
- Mailpit UI: `http://127.0.0.1:8025`

---

## 5) Validation and Error Handling

- Validation errors: `422`
- Invalid login credentials: `401`
- Unauthorized access to protected routes: `401`
- Forbidden access to other user's order: `403`
- Order processing unexpected error: `500` with safe message
- Insufficient stock: `422` with descriptive message

Validation classes:
- `RegisterRequest`
- `LoginRequest`
- `StoreProductRequest`
- `UpdateProductRequest`
- `StoreOrderRequest`

---

## 6) Redis Caching

Implemented in product APIs:
- `GET /products`
- `GET /products/{id}`

Mechanism:
- Cache keys include filters/page and version number.
- Version key: `products:cache:version`
- On product create/update/delete and order placement, cache version increments to invalidate stale cache.

---

## 7) API Rate Limiting

Custom rate limiters:
- `auth`: 10 requests/minute per IP
- `orders`: 30 requests/minute per user/IP
- `api`: 60 requests/minute per user/IP

Configured in:
- `app/Providers/RouteServiceProvider.php`

Applied in:
- `routes/api.php`

---

## 8) PHPUnit Tests

Implemented feature tests:
- `tests/Feature/AuthApiTest.php`
- `tests/Feature/ProductApiTest.php`
- `tests/Feature/OrderApiTest.php`

Run tests:
- `php artisan test`

These cover:
- auth endpoints
- product CRUD and filters
- order placement, stock reduction, and queued job dispatch

---

## 9) Swagger / OpenAPI Documentation

OpenAPI spec file:
- `docs/openapi.yaml`

You can:
- Import this file into [Swagger Editor](https://editor.swagger.io/)
- Or use any OpenAPI viewer tool

---

## 10) Postman Collection

Collection file:
- `docs/postman/Mini-Order-Management.postman_collection.json`

Import into Postman and set:
- `base_url` (default `http://127.0.0.1:8000/api`)
- `token` (from login response)

---

## 11) Database and Seed Data

Uses migrations and foreign keys.

Main tables:
- `users`
- `products`
- `orders`
- `order_items`
- `personal_access_tokens`

Seeder creates:
- demo user: `demo@example.com` / `password123`
- 20 sample products

---

## 12) Submission Requirements Checklist

-  ✅ GitHub-ready Laravel project
-  ✅ README with setup instructions
-  ✅ API endpoint list
-  ✅ R&D feature implementation + explanation
-  ✅ Docker setup
-  ✅ PHPUnit tests
-  ✅ Swagger/OpenAPI documentation
-  ✅ Postman collection







