
# Bella Vista Oasis Spa

Bella Vista Oasis Spa is a PHP and MySQL spa reservation and management system. It includes a customer-facing booking portal and an administrative console for appointments, payments, therapists, rooms, memberships, analytics, and customer operations.

## Features

### Customer portal

- Create an account and sign in
- Browse spa services and treatment packages
- Check live appointment availability
- Book individual, couples, family, and foot care services
- Manage appointments and view payment details
- Submit payment proof and QR check-in passes
- Earn and redeem loyalty rewards
- Update profile information and request account support

### Management portal

- Dashboard and operational analytics
- Appointment calendar and booking management
- Customer, therapist, room, and service management
- Payment verification and receipt workflows
- Membership and loyalty administration
- QR-based arrivals and check-in
- Blocked dates, maintenance, and availability controls
- Reports and CSV exports

## Technology

- PHP 8+
- MariaDB or MySQL
- PDO with prepared statements
- HTML, CSS, and JavaScript
- phpMyAdmin
- XAMPP or an equivalent Apache/PHP/MySQL environment

No Composer packages or Node.js build step are required.

## Project structure

```text
Bella-Vista-Oasis/
|-- Admin/                 # Management portal, APIs, and shared admin assets
|   |-- auth/              # Administrator login, password reset, and logout
|   |-- config/            # Database and application configuration
|   |-- includes/          # Admin data and workflow helpers
|   `-- api/               # JSON endpoints used by admin pages
|-- customer/              # Customer-facing portal
|   |-- auth/              # Customer authentication and form handlers
|   |-- config/            # Customer configuration and shared database setup
|   |-- includes/          # Customer session, loyalty, and QR helpers
|   `-- api/               # Customer availability and QR endpoints
|-- database/
|   `-- bella_vista_oasis.sql
|-- uploads/               # Uploaded room images
`-- index.php              # Redirects visitors to the customer portal
```

## Local setup with XAMPP

1. Install XAMPP with Apache, PHP, and MySQL/MariaDB.
2. Copy or clone this repository into `C:\xampp\htdocs\Bella-Vista-Oasis`.
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Create a database named `bella_vista_oasis`.
6. Import `database/bella_vista_oasis.sql` into the new database.
7. Verify the database settings in `Admin/config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bella_vista_oasis');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '/bella-vista-oasis');
```

If the project is installed under a different folder name, update `BASE_URL` and use the same folder name in the browser URL. The customer module shares the database configuration from the admin module.

## Running the application

With the project located in `C:\xampp\htdocs\Bella-Vista-Oasis`, open:

- Customer portal: `http://localhost/Bella-Vista-Oasis/customer/`
- Administrator login: `http://localhost/Bella-Vista-Oasis/Admin/auth/login.php`

If the repository directory is renamed to `bella-vista-oasis`, use `http://localhost/bella-vista-oasis/customer/` and `http://localhost/bella-vista-oasis/Admin/auth/login.php`.

The database import includes seed data for services, rooms, therapists, memberships, and a sample administrator account. Configure and rotate administrator passwords through the database or reset workflow before deploying publicly.

## Configuration

Main settings are in `Admin/config/database.php`.

| Setting | Purpose |
|---|---|
| `DB_HOST` | MariaDB/MySQL server |
| `DB_NAME` | Application database name |
| `DB_USER` | Database username |
| `DB_PASS` | Database password |
| `BASE_URL` | Public base path of the project |
| `MAX_ATTEMPTS` | Failed login attempts before temporary lockout |
| `LOCK_MINUTES` | Administrator login lockout duration |
| `RESET_TOKEN_MINUTES` | Password reset token lifetime |
| `SHOW_RESET_LINK` | Whether password reset UI shows a direct reset link |

Set `SHOW_RESET_LINK` to `false` outside local development. To override the uploaded payment-proof directory, uncomment and configure `PAYMENT_PROOF_DIR` in the same configuration file.

## Database

The SQL dump creates the database schema and includes starter records. Re-importing it into an existing database may conflict with existing tables or IDs, so back up the database before restoring.

Key domains represented in the schema include:

- Administrators and audit logs
- Customers and customer sessions
- Services and service add-ons
- Rooms, room pricing, and maintenance
- Therapists and availability
- Appointments and check-ins
- Payments and payment verification
- Memberships, loyalty, and rewards
- Blocked dates and operational settings

## Production checklist

- Use a dedicated database account with only required privileges
- Replace empty database credentials and all sample passwords
- Set a secure session configuration and enable HTTPS
- Keep `SHOW_RESET_LINK` disabled
- Restrict uploaded files and payment-proof directories
- Configure PHP error display and server logging
- Back up the database and uploaded files regularly
- Review file and directory permissions
