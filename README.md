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
- Active payment methods for signed-in customers and public shipping methods.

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

The default seeder initializes system data. To populate a disposable local database with sample records, run `php artisan db:seed --class=DemoDataSeeder`. For production and staging, follow the [production safety and deployment guide](docs/deployment/production-safety.md).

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

## Stores and staff

Existing records belong to the `main` branch of the `default` storefront. A store shares its catalog, currency rates and receiving QR across its branches. Stock, carts, orders, payments and invoices belong to one branch.

After migrating and seeding the existing permissions, create or register the owner's account, then run `php artisan stores:set-owner OWNER_EMAIL` once with that existing email. The command uses the account's existing login credentials.

1. Open **Stores** in Swagger. The super administrator creates a store with `POST /api/admin/stores`. Each store starts with a `main` branch. The owner or the store manager can add branches with `POST /api/admin/stores/{store}/branches`.
2. The owner assigns one manager with `PUT /api/admin/stores/{store}/manager` using the account's `user_id`. The owner assigns a cashier with `PUT /api/admin/stores/{store}/staff/{user}` using the branch's `branch_id`. The owner and store manager can list cashier assignments with `GET /api/admin/stores/{store}/staff`. Removing an assignment retains the account.
3. Select **Store slug** and **Branch slug** at the top of Swagger. API clients send `X-Store` and `X-Branch`. Managers can switch between branches in their own store. Cashiers use their assigned branch and can list its invoices and collect direct cash or Sham Cash. Customers can discover branch slugs with `GET /api/stores/{store}/branches`.

Global account and address administration requires the super administrator. Older admin accounts can continue operating the default store until the owner assigns its manager.

## API Testing

Postman collections are included in the repository.

They are organized into the following groups:

- Authentication
- Admin
- User
- Guest / Public

Import the collections into Postman and configure the base URL and authentication token before sending requests.

### Swagger UI

Open `/api/doc` on the API server. Sign in with `POST /api/login`, then paste the returned Sanctum token into **Authorize**.

### Management dashboards

Open `/panel` or follow **لوحات الإدارة** in Swagger. Sign in with your existing work account. The server directs the owner to `/panel/owner`, the assigned store manager to `/panel/manager`, and the assigned cashier to `/panel/cashier`. The dashboards use the same store, branch and payment APIs as Swagger. The dashboard session uses the configured Laravel session driver.

### Checkout and payment

1. Call `GET /api/paymeth` to load active payment options.
2. Send the selected `payment_method_id` with `address_id` and `shipping_method_id` to `POST /api/saleOrder`. Checkout creates the order and pending payment. Direct cash and Sham Cash issue the invoice after confirmation.
3. For direct cash, use `GET /api/payments` to find the payment ID in the selected branch. After receiving the money, send the actual `amount` as a decimal string and `currency_code` to `PATCH /api/payments/{id}/confirm`. The server compares both values against checkout and records who confirmed the payment. Repeat confirmation returns the same invoice. Find invoices under `GET /api/Admininvoices`.

#### Sham Cash

1. In Swagger, authorize an admin account and open `POST /api/admin/payment-methods/sham-cash/qr`. Upload the receiving QR image in the `qr_image` field. A successful upload enables Sham Cash. Replacing the image applies to new orders.
2. As the customer, get the available payment currencies from `GET /api/sham-cash/currencies`. Use `POST /api/sham-cash/checkout` with the address and shipping method. Swagger offers USD and SYP in the `X-Currency` selector. Checkout returns the order ID and `sham_cash` with the amount, currency, merchant reference and `qr_image_url`. Fetch the image using the customer Bearer token.
3. After transferring the exact amount, the customer sends the operation number to `POST /api/my-orders/{order}/sham-cash/reference` as `transfer_reference`. The order changes to `awaiting_verification`.
4. The merchant checks the operation number, received amount and currency in the Sham Cash account, then sends those three values as `transfer_reference`, `amount` and `currency_code` to `PATCH /api/payments/{id}/confirm`. Use the payment ID from checkout for this step. Repeating the same approval returns the same invoice.
5. Poll `GET /api/my-orders/{order}/sham-cash` for the result. The server compares the transfer against the order's saved amount and currency. For a short transfer, `underpaid` shows the required amount, the amount received, and the shortfall. For excess amounts or a different currency, `awaiting_review` shows the reason and the actual transfer details. Only a full match returns `paid` and an invoice. The admin payment detail includes the review history.

For the Syrian pound rate, staff with currency management permission find `SYP` in `GET /api/Admincurrencies` and update it with `PUT /api/Admincurrencies/{id}`. Send just `rate` as the number of Syrian pounds per USD. The current rate applies to new checkouts, and existing orders keep their checkout amounts.

In Swagger, open **Admin - Payments** to list payment records. Use `filter[status]=paid` for confirmed payments and `filter[currency_code]=USD` or `SYP` to see one currency. Open `GET /api/payments/{id}` with the payment ID to see the original product names, quantities and unit prices. The record uses the checkout amount and exchange rate alongside the date of payment confirmation.

#### Sham Cash sandbox

Use a separate SQLite file and set these variables in the shell that will run Artisan. The sandbox stores its QR uploads separately and must run in the testing environment. Bind the test server to loopback.

```powershell
$env:APP_ENV = 'testing'
$env:APP_URL = 'http://127.0.0.1:8011'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = Join-Path (Get-Location).Path 'database/sham-cash-sandbox.sqlite'
$env:DB_URL = ''
$env:SHAM_CASH_SANDBOX = 'true'
$env:SESSION_DRIVER = 'database'
if (-not (Test-Path -LiteralPath $env:DB_DATABASE)) {
    New-Item -ItemType File -Path $env:DB_DATABASE | Out-Null
}
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8011 --no-reload
```

Open `http://127.0.0.1:8011/api/doc#/Sham-Cash` to find the checkout, reference submission, approval and status endpoints in one section. Use a test image and operation number, and follow the customer and admin steps above. Use `order.id` for reference submission and status and `sham_cash.payment_id` for admin approval. You can also use `POST /api/payment-sandbox/sham-cash/{order}/confirm` to simulate the future provider path using the checkout's `merchant_reference`, `amount`, `currency_code`, and a test `transaction_id`.

Automatic provider verification requires the official API credentials and technical documentation for linking merchant references and verifying transfers. After authenticating a successful provider transfer, the integration can call the same settlement service used by staff approval. Until then, the customer submits the operation number and waits for the merchant to check the transfer.

#### Visa simulation

On a local or testing environment, authorize an admin with permission to confirm payments. Call `POST /api/admin/payment-sandbox/visa` with `{"scenario":"success"}` or `{"scenario":"failure"}`. The endpoint returns a simulated outcome without accepting any card data or saving orders or payments. Visa stays unavailable to customers.

In local development, `php artisan db:seed --class=PaymentMethodSeeder` adds the sample payment options. Production initialization preserves the payment options already configured for the store.

## Shipping and returns

Open an order in the staff dashboard to mark it ready, enter the carrier and tracking number when it ships, then record delivery. The storefront shows those updates and the expected delivery date. Direct cash orders can ship while payment is pending.

Customers can cancel eligible pending orders before shipment and request a return for a quantity of a delivered, paid item. Staff review the request and record its receipt, with a choice to restock resellable items. The refunded merchandise amount is calculated from the original order. Staff record the amount, currency, and reference after issuing the refund through the payment method. The customer can follow the return and refund in the order.

## Order notifications

The storefront and staff dashboards show in-app notifications and an unread count for the selected branch. Customers receive checkout, payment, shipping, cancellation, and return updates. Store managers and the owner receive new-order and return alerts. Cashiers receive cash order and Sham Cash verification alerts for their assigned branch. Select a notification to mark it read and open the record.

## Customer email verification

New customers verify a case-sensitive, 12-character code containing uppercase and lowercase letters, digits, and an underscore before signing in. Registration in the storefront opens the verification page. In Swagger, register under Auth, then use the verify or resend operation with the same email address. Codes expire in ten minutes. A new code can be requested after one minute, and a code stops accepting attempts after five incorrect guesses. A change to a customer's email requires confirmation of the new address.

For Resend delivery, set `MAIL_MAILER=resend`, `RESEND_API_KEY`, and `MAIL_FROM_ADDRESS` in the server environment. Use `onboarding@resend.dev` to test with the email associated with your Resend account. To send to customers, use a sender address on a domain verified in Resend.

The SMTP transport is also supported. Set `MAIL_MAILER=smtp` and configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS`. Use `MAIL_SCHEME` when required by the SMTP provider. A log-only mailer reports delivery as unavailable.

## Known Limitations

- Live automatic Sham Cash verification and online card processing require their respective provider integrations.
- Shipping updates are entered by staff. Automatic carrier tracking and refund payouts require provider integration.
- Notifications are delivered in the web app. Email, SMS and system push notifications require their own integration.

## Frontend

Open /shop to browse products, sign in with a customer account, and review the order total including shipping before checkout. The storefront shows the saved Sham Cash amount and currency, accepts the transfer reference, and refreshes the order and invoice after payment confirmation. Staff use /panel to manage stores and confirm payments. The Flutter application is maintained separately.

## Author

**Radoan Al-Dalati**

GitHub: [RadoanAlDalati](https://github.com/RadoanAlDalati)

Repository: [laravel-ecommerce-api](https://github.com/RadoanAlDalati/laravel-ecommerce-api)
