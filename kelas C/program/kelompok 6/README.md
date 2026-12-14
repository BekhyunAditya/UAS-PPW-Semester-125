# PetRide
### Pet Transportation Booking Information System

Project team: Andhika Rendi Firsta and Wisnu Drajad Utomo

PetRide is our final Basic Web Programming semester project: a web-based pet transportation booking system developed as a university group project. Customers can register pets and create bookings, administrators can manage bookings and assign couriers, and couriers can update delivery progress.

The application is intended to run locally for project testing and presentation. It does **not** process real payments or transfer money. Payment methods and payment-status changes are simulated in the project database.

---

## 1. Project features

- Customer registration, login, logout, pet profiles, and booking history.
- Courier registration, login, availability, assigned tasks, and delivery status updates.
- Administrator login, booking management, courier assignment, customer directory, and database viewer.
- Service catalogue with prices stored in SQLite.
- Booking cancellation rules for customers and administrators.
- Demo payment records with manually updated statuses.
- English and Indonesian interface.
- PHP REST API used by the frontend.
- Automated PHP model and controller tests.

## 2. Technology

- **Frontend:** HTML, CSS, and JavaScript.
- **Backend:** Native PHP (no PHP framework).
- **Database:** SQLite.
- **Database access:** PDO with the SQLite driver.
- **Local development server:** PHP built-in web server.

No Composer install, MySQL server, Apache, or Node.js build step is required for the current project.

## 3. Requirements

For a Windows setup, install or prepare:

1. **PHP 8.0 or newer**, with the command-line executable available. The PHP code uses PHP 8 features. For Windows downloads, use the [official PHP for Windows downloads](https://windows.php.net/download/). Extract the PHP package to a folder of your choice and use the included `php.exe`.
2. PHP extensions **PDO**, **pdo_sqlite**, and **sqlite3** enabled.
3. A modern browser such as Chrome, Edge, or Firefox.
4. The PetRide project files.

The commands below use `php`, which assumes the folder containing `php.exe` has been added to your Windows `PATH`. If PHP is not on `PATH`, use the full path to your own executable instead (for example, `& "C:\path\to\php.exe" -v` in PowerShell).

### Check PHP and SQLite support

Open PowerShell and run:

```powershell
php -v
php -m
```

The module list should include:

- `PDO`
- `pdo_sqlite`
- `sqlite3`

To see which configuration file PHP is loading:

```powershell
php --ini
```

If SQLite modules are missing:

1. Open the loaded `php.ini` shown by the command above. If PHP does not have one yet, copy `php.ini-development` to `php.ini` in the PHP installation folder.
2. Make sure the extension directory points to PHP's `ext` folder. A typical Windows setting is:

   ```ini
   extension_dir = "ext"
   ```

3. Find these lines and remove the leading semicolon, if present:

   ```ini
   extension=pdo_sqlite
   extension=sqlite3
   ```

4. Save `php.ini`, then run `php -m` again to confirm the modules appear.

If the modules still do not load, check that the PHP package and extension files are from the same PHP distribution and architecture.

## 4. Download the project

Download the ZIP from the GitHub repository:

[PetRide GitHub repository](https://github.com/AndhikaRendi/Petride-6th-group-)

Choose **Code → Download ZIP**, then extract it.

The repository contains a folder named `petrideGIT`. Open that folder in PowerShell or in your code editor. It is the **project root**: it contains `app`, `config`, `database`, `docs`, `public`, and `tests`.

For example, if you extracted the repository into your Documents folder:

```powershell
cd "C:\path\to\extracted-repository\petrideGIT"
```

Your extracted repository folder may have a slightly different name. The important point is to run the commands below from inside `petrideGIT`, not from the outer repository folder.

## 5. Create the SQLite database

A fresh copy of the repository does not contain a ready-made `petride.sqlite` database. Create it by running the setup script from the `petrideGIT` project root:

```powershell
php database\setup.php
```

A successful setup prints a message similar to:

```text
PetRide database created or updated successfully!
Database location: ...\petrideGIT\database\petride.sqlite
```

The setup script creates the tables and applies the small booking-detail migration used by the project. It uses `CREATE TABLE IF NOT EXISTS` and does not intentionally erase existing records.

You can verify that the tables exist:

```powershell
php database\verify.php
```

The generated database file is:

```text
database/petride.sqlite
```

**Important: protect this file.** It contains the local users, pets, services, bookings, couriers, and payment records. When downloading a newer project ZIP to update an existing installation, do not overwrite or delete your existing `database/petride.sqlite` file. Back it up before making project updates.

### Reset the entire database (destructive)

Use this only when you intentionally want to erase **all** existing PetRide data and start over. The reset removes all administrator, customer, and courier accounts; pets; services; bookings; payment records; and remember-me sessions. It cannot be undone.

1. Stop the PHP development server with **Ctrl + C** and close any other program that may be using the database.
2. From the `petrideGIT` project root, run:

   ```powershell
   php database\reset.php
   ```

3. Read the warning and type `RESET` in uppercase when prompted. Any other response cancels the operation.
4. The script deletes the existing SQLite database and its SQLite sidecar files, then recreates an empty database using the current schema. It prints the exact database path and verifies that the user and remember-me session counts are both zero.
5. You can run `php database\verify.php` to see the exact SQLite file path, user count by role, remember-me session count, and database integrity.
6. To clear the old email shortcuts saved in your browser, open `http://127.0.0.1:8001/app/views/login.php?clear-saved=1` after starting the server. This clears only PetRide's saved-account shortcuts in that browser; it does not clear passwords saved separately by the browser's password manager.
7. Create a new administrator with `php database\create_admin.php`, then add your services again through **Admin Dashboard → View Database → Services**.

This reset command is separate from `database/setup.php`. The normal setup command remains non-destructive and should be used for a fresh setup or to apply the project's table updates without intentionally deleting existing records.

## 6. Create the first administrator account

The first administrator is created from the command line. Do this after creating the database.

From the `petrideGIT` project root, run:

```powershell
php database\create_admin.php
```

The script asks for:

- Administrator name
- Email address
- Password
- Password confirmation

Use a password with at least 8 characters. **The password is visible while you type it in the terminal**, so keep the terminal private.

When successful, the script confirms that the administrator account was created and shows its user ID. The password is stored as a password hash in the database.

The script only creates the first administrator. If an administrator already exists, it exits without creating another one. In that case, use the existing administrator account.

After the first administrator is created, you can sign in through the normal PetRide login page.


## 7. Add services before creating bookings

A newly initialized database has no service catalogue entries. Add the services your group wants to demonstrate:

1. Start the local server (see the next section) and sign in with the administrator account.
2. Open **View Database** from the admin dashboard.
3. Choose the **Services** table.
4. Enter a service name, description, and price, then add the service.
5. Repeat for any other services required by your demonstration.

Enter service prices as whole Rupiah numbers without dots or commas. For example, enter `85000` for **Rp 85.000**.

Customers will see the saved services on the booking page.

## 8. Start the local PHP server

**Recommended setup: use two separate PowerShell windows.** Both windows should be opened in the `petrideGIT` project root (the folder containing `app`, `config`, `database`, `public`, and `tests`).

### PowerShell window 1 — PHP server

In the first window, run the PHP built-in server:

```powershell
php -S 127.0.0.1:8001 -t "$PWD"
```

This window is now dedicated to the web server. Leave it open while using PetRide; it displays server activity and must keep running for the website to work. To stop the server, press **Ctrl + C** in this window.

### PowerShell window 2 — project commands

Open a second PowerShell window and change its current directory to the same `petrideGIT` project root:

```powershell
cd "C:\path\to\extracted-repository\petrideGIT"
```

Keep this window at the project root. Use it to run project commands such as database setup, administrator creation, database verification, automated tests, and other PHP scripts. You can use this second window while the PHP server continues running in the first window. Do not start another PHP server in this second window.

If you have not initialized the database or created the first administrator yet, run those setup commands from the project root in a PowerShell window before signing in. The commands are described in the earlier sections of this README.

Open the application in your browser:

**[http://127.0.0.1:8001/app/views/home.php](http://127.0.0.1:8001/app/views/home.php)**

Do not open the PHP files directly with `file://`; they must be served through PHP.

If port 8001 is already in use, choose another available port, such as 8002:

```powershell
php -S 127.0.0.1:8002 -t "$PWD"
```

Then open `http://127.0.0.1:8002/app/views/home.php`. Use the same host and port consistently in the browser; do not switch between `localhost` and `127.0.0.1` during a session.

### Main pages

| Page | Local URL |
|---|---|
| Home | `http://127.0.0.1:8001/app/views/home.php` |
| Login | `http://127.0.0.1:8001/app/views/login.php` |
| Customer registration | `http://127.0.0.1:8001/app/views/register.php` |
| Courier registration | `http://127.0.0.1:8001/app/views/courier-register.php` |
| Customer dashboard | `http://127.0.0.1:8001/app/views/dashboard.php` |
| Courier dashboard | `http://127.0.0.1:8001/app/views/courier-dashboard.php` |
| Admin dashboard | `http://127.0.0.1:8001/app/views/admin-dashboard.php` |

Sign in through the login page. PetRide redirects signed-in users to the dashboard for their account role.

## 9. Create test accounts

### Customer
Use **Create an Account** on the home page, or open the customer registration page. After registering, sign in and add a pet before creating a booking.

### Courier
Use the courier registration page. A newly registered courier starts as **Unavailable**. Sign in to the courier portal and set the status to **Available** before an administrator can assign a booking.

### Administrator
Use the account created with `database/create_admin.php`. Administrator accounts are not created through the public customer registration form.

## 10. Run the automated PHP tests

Make sure the database has been initialized first. Run these commands from the `petrideGIT` project root:

```powershell
php tests\test_user_model.php
php tests\test_models.php
php tests\test_auth_controller.php
php tests\test_remember_token.php
php tests\test_controllers.php
```

Each test script prints its results in PowerShell. The test files use transactions and roll back their test records so that test accounts and test bookings are not intentionally left in the project database.

## 11. Troubleshooting

### `could not find driver`
PHP cannot find the SQLite PDO driver. Check the loaded `php.ini` and confirm that `pdo_sqlite` and `sqlite3` appear in `php -m`. Restart the PHP server after changing the configuration.

### `PetRide database was not found`
Run `php database\setup.php` from inside the `petrideGIT` project root. Confirm that `database\petride.sqlite` was created.

### The browser shows a 404 or the PHP code is downloaded/displayed
Make sure the PHP server is running and open the full local URL ending in `/app/views/home.php`. Do not open the file from Windows Explorer.

### The server says the address/port is already in use
Another process is using the selected port. Stop the other PHP server with Ctrl + C, or choose another port (for example, 8002) and use the matching browser URL.

### The admin creation script says an administrator already exists
This is expected when an admin account has already been created in the current database. Use that account to sign in. Do not delete the SQLite database just to create another administrator.

### A page still looks unchanged after updating files
Make sure the new project files were copied into the existing `petrideGIT` folder, restart the PHP server, and hard-refresh the browser with **Ctrl + Shift + R**. Keep the existing `database/petride.sqlite` file.

### Login or API requests do not keep the signed-in session
Use the same host and port consistently for the server and browser. Do not alternate between `localhost` and `127.0.0.1`, because the browser treats their session cookies separately.

## 12. Project structure

```text
petrideGIT/
├── app/
│   ├── controllers/    # PHP request and business-logic controllers
│   ├── includes/       # Shared authentication and page helpers
│   ├── models/         # Database models
│   └── views/          # Customer, courier, and admin pages
├── config/
│   └── database.php    # PDO connection to SQLite
├── database/
│   ├── create_admin.php
│   ├── reset.php
│   ├── schema.sql
│   ├── setup.php
│   └── verify.php
├── docs/
│   └── api-guide.md    # REST API guide
├── postman/            # Postman collection
├── public/
│   ├── api/            # REST API entry point
│   ├── css/
│   ├── images/
│   └── js/
├── routes/
└── tests/              # PHP model and controller tests
```

## 13. API and project notes

- API entry point: `public/api/index.php`.
- API requests use the `route` query parameter. For example: `http://127.0.0.1:8001/public/api/index.php?route=services`.
- API routes that require login use the same PHP session as the website.
- More API route details and example request bodies are in [docs/api-guide.md](petrideGIT/docs/api-guide.md) when viewed from the repository root.
- The Postman collection is located in `postman/`.

## 14. Demo limitations

PetRide is a final Basic Web Programming semester project and local prototype, not a deployed commercial transport service.

- The PHP built-in server is for local development and demonstration, not production hosting.
- Demo payment methods and statuses do not connect to banks, cards, QRIS, or e-wallet providers.
- No real money is charged, transferred, or refunded.
- Courier delivery progression is updated through the dashboard; live GPS tracking is not implemented.
- Use fictional or consented test data for classroom demonstrations.
