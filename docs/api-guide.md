# PetRide REST API guide

## Start the local server

Open PowerShell in the `petrideGIT` project folder and run:

```powershell
C:\php\php.exe -S localhost:8000
```

The REST API entry point is:

```
http://localhost:8000/public/api/index.php
```

This project uses a `route` query parameter so it works with PHP's built-in development server without URL rewrite configuration.

Example public request:

```
GET http://localhost:8000/public/api/index.php?route=services
```

For requests with a body, use the `Content-Type: application/json` header and send a JSON object. The API returns JSON for successful and failed requests.

Postman keeps the PHP session cookie after login. Use the same Postman collection and cookie jar for authenticated requests.

## Authentication

| Method | Route | Access |
|---|---|---|
| POST | `?route=auth/register` | Public |
| POST | `?route=auth/login` | Public |
| GET | `?route=auth/me` | Signed in |
| POST | `?route=auth/logout` | Signed in |

Register JSON:

```json
{
  "full_name": "Example Customer",
  "email": "customer@example.test",
  "phone": "081234567890",
  "password": "ExamplePass123",
  "confirm_password": "ExamplePass123"
}
```

Login JSON:

```json
{
  "email": "customer@example.test",
  "password": "ExamplePass123"
}
```

A successful login creates a PHP session. The browser or Postman must keep the session cookie for later protected requests.

## Services

| Method | Route | Access |
|---|---|---|
| GET | `?route=services` | Public |
| POST | `?route=services` | Admin |
| PUT / PATCH | `?route=services/{service_id}` | Admin |
| DELETE | `?route=services/{service_id}` | Admin |

Service JSON:

```json
{
  "name": "Veterinary Visit",
  "description": "Pet transport to a veterinary clinic",
  "price": 85000
}
```

## Pets

| Method | Route | Access |
|---|---|---|
| GET | `?route=pets` | Customer |
| POST | `?route=pets` | Customer |
| PUT / PATCH | `?route=pets/{pet_id}` | Owner customer |
| DELETE | `?route=pets/{pet_id}` | Owner customer |

Pet JSON:

```json
{
  "pet_name": "Mochi",
  "pet_type": "Cat",
  "breed": "Domestic Shorthair",
  "age": 3,
  "notes": "Friendly"
}
```

Customers can only view or change pets linked to their own account.

## Couriers

| Method | Route | Access |
|---|---|---|
| GET | `?route=couriers` | Admin |
| POST | `?route=couriers` | Admin |
| GET | `?route=courier/me` | Courier |
| PATCH | `?route=couriers/{courier_id}/availability` | Admin or that courier |
| DELETE | `?route=couriers/{courier_id}` | Admin |

Create courier JSON:

```json
{
  "user_id": 4
}
```

Availability JSON:

```json
{
  "status": "available"
}
```

Availability values: `available`, `unavailable`, and `busy`. Couriers can choose Available or Unavailable only when they have no active delivery. Busy is set automatically when an admin assigns an order and is cleared after the order is completed or cancelled. An active courier cannot manually change availability.

## Orders

| Method | Route | Access |
|---|---|---|
| GET | `?route=orders` | Admin |
| GET | `?route=orders&status=pending` | Admin |
| POST | `?route=orders` | Customer |
| GET | `?route=orders/mine` | Customer |
| GET | `?route=orders/assigned` | Courier |
| POST | `?route=orders/{order_id}/assign` | Admin |
| PATCH | `?route=orders/{order_id}/status` | Admin, assigned courier, or owning customer (limited) |

Create order JSON:

```json
{
  "pet_id": 1,
  "service_id": 1,
  "pickup_location": "Pickup address",
  "destination": "Destination address",
  "pickup_date": "2026-12-20",
  "pickup_time": "10:00",
  "notes": "Please handle gently."
}
```

Assign courier JSON:

```json
{
  "courier_id": 2
}
```

Update status JSON:

```json
{
  "status": "in_transit"
}
```

Order statuses: `pending`, `confirmed`, `picked_up`, `in_transit`, `completed`, `cancelled`.

Admins can assign an available courier to a pending order. Assignment changes the order to `confirmed` and the courier to `busy`. The admin dashboard displays live orders and available couriers. Customers can cancel only their own pending orders. Admins can cancel any unfinished order (pending, confirmed, picked up, or in transit), including overriding a courier assignment or a trip that has started. Completed and already-cancelled orders cannot be cancelled again. When an assigned order is cancelled, its courier is marked available again. Couriers can view only their own assigned orders and must update them in sequence: `confirmed → picked_up → in_transit → completed`. The courier dashboard also displays completed and cancelled assignment history. A courier becomes available again after completing a delivery.

## Payments

| Method | Route | Access |
|---|---|---|
| POST | `?route=orders/{order_id}/payment` | Owning customer |
| GET | `?route=orders/{order_id}/payment` | Owning customer or admin |
| GET | `?route=payments` | Admin |
| GET | `?route=payments&status=pending` | Admin |
| PATCH | `?route=payments/{payment_id}/status` | Admin |

Create payment JSON:

```json
{
  "payment_method": "Bank transfer (demo)"
}
```

Update payment status JSON:

```json
{
  "status": "paid"
}
```

Payment statuses: `pending`, `paid`, `failed`, `refunded`.

Supported classroom-demo methods are `Cash on delivery`, `Bank transfer (demo)`, and `E-wallet (demo)`. Creating a payment only adds a pending record to the local SQLite database. There is no bank, card, QRIS, or e-wallet connection and no money is charged or transferred. An administrator manually changes the status to Paid, Failed, or Refunded through the admin dashboard. Customers cannot create payment records for cancelled bookings, and each booking can have at most one payment record.

The order total is read from the selected service record; the browser cannot submit or override a price. Pickup time and notes are optional order details stored with the booking.

## Admin customer directory

| Method | Route | Access |
|---|---|---|
| GET | `?route=customers` | Admin |

The admin customer directory returns registered accounts with the `customer` role only. Each row includes the customer ID, name, email, phone number, and total booking count. Password hashes and addresses are not returned. Courier and administrator accounts are excluded.

## Admin database viewer and service setup

Open `app/views/admin-database.php` while signed in as an administrator. The page lets admins browse the six tables, add or edit services in the Services table, and delete eligible accounts, pets, courier profiles, and services.

The catalogue can also be managed through the API:

| Method | Route | Access |
|---|---|---|
| GET | `?route=database` | Admin |
| GET | `?route=database/{table_name}` | Admin |
| DELETE | `?route=database/{table_name}/{record_id}` | Admin; supported tables only |

Deletion is intentionally limited to `users`, `hewan`, `kurir`, and `layanan`. Administrator accounts cannot be deleted from this screen. A customer account with booking history, a pet used by an order, or a service used by an order is protected by the database relationship rules. Removing a courier profile does not remove the linked user account. Orders and payments cannot be deleted through this viewer.

### Set up the service catalogue

1. Sign in with your admin account.
2. Open **Database** from the admin dashboard.
3. Select **Services** in the table list.
4. Enter a service name, a short description, and its price in IDR, then choose **Add service**.
5. Repeat for each service your group has agreed to offer. Use **Edit** on a row to change its name, description, or price later.

Customers will automatically see the services stored in this table on the booking page. The booking API reads the price from the database; it does not trust a price submitted by the browser. Start with the real service names and prices agreed by your group rather than sample/demo prices.

## Create the first administrator

The first admin account is created using a local command-line script, not a public API route.

From the project root, run:

```powershell
C:\php\php.exe database/create_admin.php
```

The script asks for a name, email, and password. Password input is visible in the terminal, so keep the terminal private. The script is CLI-only and refuses to create another administrator if one already exists.

After the frontend login form is connected in the next integration batch, use these credentials to sign in.

## Response format

Successful responses use:

```json
{
  "http_status": 200,
  "success": true,
  "message": "Request completed.",
  "data": {}
}
```

Failed responses use:

```json
{
  "http_status": 422,
  "success": false,
  "message": "A helpful error message."
}
```

The HTTP status code matches the `http_status` value. Unhandled server exceptions are logged by PHP and return a generic JSON error rather than exposing database details.


## Courier registration and login

- `POST /public/api/index.php?route=auth/register-courier`
  - Public courier self-registration.
  - JSON body: `full_name`, `email`, `phone`, `password`, and `confirm_password`.
  - Creates a user with role `courier` and a linked courier profile in one transaction. New profiles start with availability `unavailable`.
- `POST /public/api/index.php?route=auth/login`
  - Optional JSON field `expected_role: "courier"` makes the courier portal reject non-courier accounts before starting a session.
- Courier self-profile: `GET /public/api/index.php?route=courier/me`
- Courier availability: `PATCH /public/api/index.php?route=couriers/{courier_id}/availability` with JSON body `{"status":"available"}`, `{"status":"unavailable"}`, or `{"status":"busy"}`.
