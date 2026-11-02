# E-Commerce Backend API

A RESTful API for an e-commerce application, developed using Laravel and PostgreSQL.

The project handles the main operations of an online store, including user authentication, product management, inventory, shopping carts, orders, invoices, and payment-related operations.

The backend is designed to be consumed by a separate Flutter application.

## Technologies

- PHP 8.3+
- Laravel 13
- PostgreSQL
- Laravel Sanctum
- Spatie Laravel Permission
- Spatie Laravel Query Builder
- Postman

## Application Features

### Authentication and Access Control
- User registration, login, and logout.
- Token-based authentication using Laravel Sanctum.
- Role and permission management using Spatie Laravel Permission.
- Separate access permissions for administrators and regular users.

### Users and Addresses
- User profile management.
- Administrative user management.
- Address management for users and administrators.

### Products and Catalog
- Product, category, and brand management.
- Product variants with individual SKUs and prices.
- Product image uploads and management.
- Product specifications and variant-specific values.
- Public endpoints for browsing catalog data.

### Inventory
- Inventory management for product variants.
- Stock quantity updates.
- Stock validation during cart and checkout operations.
- Database locking during stock operations.

### Shopping Cart
- User cart management.
- Adding, updating, and removing cart items.
- Quantity and stock validation.
- Administrative access to cart records.

### Orders and Invoices
- Checkout and order creation.
- Order items management.
- Invoice generation during checkout.
- User access to personal orders and invoices.
- Administrative order management.

### Payments and Shipping
- Payment methods management.
- Payment record creation and administrative operations.
- Shipping methods management.
- Public access to available payment and shipping methods.

## Implementation Details

The application uses Laravel's Eloquent ORM for database operations and relationships.

Other implementation details include:

- Form Request classes for input validation.
- API Resources for controlling JSON response structures.
- Eager loading to reduce unnecessary database queries.
- Pagination for listing endpoints.
- Filtering, searching, and sorting using Spatie Query Builder.
- Soft deletes for selected models.
- Database transactions during checkout.
- Row-level locking for inventory operations.
- PostgreSQL `ILIKE` queries for case-insensitive searching.
- Partial unique indexes for selected records with soft deletes.

## Project Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Auth/
│   │   ├── Public/
│   │   └── User/
│   ├── Requests/
│   └── Resources/
└── Models/

database/
├── migrations/
└── seeders/

routes/
├── api.php
├── auth.php
├── admin.php
├── public.php
└── user.php

postman/
└── collections/
    ├── Admin/
    ├── Auth/
    ├── User/
    └── guest/
```

## Database

PostgreSQL is used as the primary database.

The main database entities cover:

- Users and Addresses
- Products, Categories, and Brands
- Product Variants and Product Images
- Specifications and Variant Specifications
- Inventory
- Carts and Cart Items
- Sale Orders and Sale Order Items
- Invoices and Payments
- Payment Methods and Shipping Methods

Foreign key constraints maintain relationships between records. Soft deletes are used where required, with partial unique indexes on selected tables to enforce uniqueness among non-deleted records.

## Installation

### Requirements

- PHP 8.3 or later
- Composer
- PostgreSQL
- PHP PostgreSQL extension (`pdo_pgsql`)

### 1. Clone the repository

```bash
git clone https://github.com/RadoanAlDalati/laravel-ecommerce-api.git
cd laravel-ecommerce-api
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure the environment

Copy `.env.example` to `.env`.

**Windows PowerShell:**

```powershell
Copy-Item .env.example .env
```

**Linux / macOS:**

```bash
cp .env.example .env
```

Configure the PostgreSQL connection in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ecommerce
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Create the database in PostgreSQL before proceeding.

### 4. Generate the application key

```bash
php artisan key:generate
```

### 5. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

### 6. Link the public storage directory

```bash
php artisan storage:link
```

### 7. Start the development server

```bash
php artisan serve
```

The API will be available at:

```text
http://127.0.0.1:8000
```

## API Testing

Postman collections are included in the repository.

They are organized into the following groups:

- Authentication
- Admin
- User
- Guest / Public

Import the collections into Postman and configure the base URL and authentication token before sending requests.

## Known Limitations

- The checkout process currently uses a predefined payment method ID.
- Payment functionality is not fully integrated.
- Multi-currency support has not been implemented.
- Order status management is limited.
- Shipping and delivery status tracking is not implemented.

## Frontend

The Flutter application is maintained separately. This repository contains the backend API only.

## Author

**Radoan Al-Dalati**

GitHub: [RadoanAlDalati](https://github.com/RadoanAlDalati)

Repository: [laravel-ecommerce-api](https://github.com/RadoanAlDalati/laravel-ecommerce-api)