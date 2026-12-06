# SmartPark Solutions

IS 6465 Group 7 final project. SmartPark is a PHP + Bootstrap + MySQL web app
that helps drivers find, reserve, and pay for parking, and helps Lot Managers
run their parking lots. Every page reads and writes the MySQL database through
PDO prepared statements; there is no session sample data.

Two roles (stored in `users.Role`):

- **Driver** (`driver`): finds parking, registers vehicles, reserves and pays
  for spots, edits or cancels reservations, and reads notifications.
- **Lot Manager** (`manager`, the admin role): manages their own parking lots,
  sees reservations and vehicles at their lots, sends time-limit alerts, runs
  the usage report, and manages user accounts.

## Folder structure

```
home.php, login.php, logout.php   Public home page, login, logout
css/styles.css                    Shared SmartPark design (Bootstrap 5.3 on top)
db/                               schema.sql, seed.sql, connection.php ($pdo)
security/                         users.sql, require-login/require-role, CSRF, Access Denied page
includes/                         header/footer, session, db.php (connection with a friendly
                                  error), helpers.php (escaping, DB error checks),
                                  notifications.php (create_notification), error-page.php
lot-management/                   CRUD 1: parking lots
user-management/                  CRUD 2: user accounts (managers only)
vehicle-management/               CRUD 3: vehicles
reservation-management/           CRUD 4: reservations + use case 1 (Reserve and Pay)
notification-management/          CRUD 5: notifications
reports/                          Use case 2: Lot Manager Usage Report
assignment-files/                 Proposal, ERD, use cases, activity diagrams, wireframes, reflection
```

Files ending in `-data.php`, `-form-fields.php`, and `reservation-summary-card.php`
are include-only helpers; opening them directly returns 403 Forbidden.

## Setup

1. Start MySQL (see "Temporary local connection example" below for a Docker
   command) and create the `smartpark` database.
2. Load the SQL files **in this order**:
   ```bash
   docker exec -i smartpark-mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" smartpark' < security/users.sql
   docker exec -i smartpark-mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" smartpark' < db/schema.sql
   docker exec -i smartpark-mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" smartpark' < db/seed.sql
   ```
   Rerun `db/seed.sql` at any time to reset the sample data.
3. Make sure PHP has both `pdo_mysql` and `mbstring` (`php -m`). `db/connection.php` uses
   `127.0.0.1:3306`, database `smartpark`, user `smartpark_user` by default;
   override with the `SMARTPARK_DB_*` environment variables if needed.
4. Run the app from the project root: `php -S 127.0.0.1:8000`, then open
   <http://127.0.0.1:8000/home.php>.

## Test accounts

| Username | Password | Role | Notes |
| --- | --- | --- | --- |
| `bsmith` | `mysecret` | Lot Manager | Manages 7 Salt Lake City lots |
| `pjones` | `acrobat` | Driver | Owns 2 vehicles and 6 reservations |
| `mrivera`, `kchen`, `dpatel` | `Password123` | Lot Manager | From `db/seed.sql` |
| `ajohnson` ... `oking` (15 drivers) | `Password123` | Driver | From `db/seed.sql` |

## CRUD sets

| # | CRUD set | Create | Read | Update | Delete |
| --- | --- | --- | --- | --- | --- |
| 1 | Parking lots (`lot-management/`) | `lot-add.php` (manager) | `lot-list.php`, `lot-details.php` | `lot-update.php` (own lots) | `lot-delete.php` (own lots; blocked if the lot has reservations) |
| 2 | Users (`user-management/`, managers only) | `user-add.php` | `users.php` (role filter), `user-details.php` | `user-update.php` (optional new password) | `user-delete.php` (not yourself; blocked if the user has reservations or lots) |
| 3 | Vehicles (`vehicle-management/`) | `vehicle-add.php` (driver) | `vehicles.php`, `vehicle-details.php` (managers: all, read-only) | `vehicle-update.php` (own) | `vehicle-delete.php` (own; blocked if used by a reservation) |
| 4 | Reservations (`reservation-management/`) | `create-reservation.php` &rarr; `reservation-summary.php` &rarr; `confirm-reservation.php` &rarr; `reservation-confirmation.php` | `reservations.php`, `reservation-details.php` | `edit-reservation.php` &rarr; `edit-reservation-summary.php` &rarr; `update-reservation.php` | `cancel-reservation.php` &rarr; `process-cancellation.php` &rarr; `cancellation-confirmation.php` (soft delete: Status = Cancelled) |
| 5 | Notifications (`notification-management/`) | `notification-add.php` (manager sends a Time Limit alert) | `notifications.php` (driver inbox with unread count; manager view for their lots) | `notification-update.php` (driver: read/unread, mark all read; manager: edit message) | `notification-delete.php` (driver dismisses their own) |

## Interactive use cases

1. **Reserve and Pay** (driver): `create-reservation.php` &rarr;
   `reservation-summary.php` (review + choose a payment method) &rarr;
   `confirm-reservation.php` &rarr; `reservation-confirmation.php`.
   Confirming runs one database transaction across five tables: it locks the
   lot (`SELECT ... FOR UPDATE`), inserts the reservation and a Completed
   payment (simulated `TXN-YYYYMMDD-####` reference, no card data), takes one
   spot from `parking_lots.AvailableSpots`, and creates a Confirmation
   notification. Any failure rolls everything back. Cancelling refunds the
   payment, frees the spot, and sends a Cancellation notification, also in
   one transaction.
2. **Lot Manager Usage Report** (manager): `reports/usage-report.php` and the
   drill-down `reports/usage-lot-details.php`. One JOIN + GROUP BY query over
   `parking_lots`, `reservations`, and `payments` shows, per lot, total /
   confirmed / completed / cancelled reservations, revenue (Completed payments
   only), and current occupancy, with date-range and lot filters and summary
   cards for total revenue, reservations, and cancellation rate.

## Security & Authorization

### Database setup

1. Load `security/users.sql` first. The users table supplies `users.UserID`, which
   the database schema may reference with foreign keys.
2. Load the database schema after the users table exists.
3. Configure the `db/connection.php` to create `$pdo`. For local
   testing only, use the temporary PDO connection example below; do not commit
   this file or any local database credentials.

The users table stores a bcrypt password hash and a database-controlled role.
Test accounts are:

| Username | Password | Role |
| --- | --- | --- |
| `bsmith` | `mysecret` | `manager` (Lot Manager) |
| `pjones` | `acrobat` | `driver` |

Roles are assigned by the database and cannot be selected on the login form.
Sessions expire after 30 minutes without activity. Login forms use CSRF
protection, and session cookies are HTTP-only with `SameSite=Lax`.

### Page access

| Access | Pages |
| --- | --- |
| Public | `home.php`, `login.php` |
| Any logged-in user | `lot-management/lot-list.php`, `lot-details.php`; `reservation-management/reservations.php`, `reservation-details.php`; `vehicle-management/vehicles.php`, `vehicle-details.php`; `notification-management/notifications.php`, `notification-update.php` |
| Manager only | `lot-management/lot-add.php`, `lot-update.php`, `lot-delete.php`; all of `user-management/`; `notification-management/notification-add.php`; all of `reports/` |
| Driver only | `reservation-management/create-reservation.php`, `reservation-summary.php`, `confirm-reservation.php`, `reservation-confirmation.php`, `edit-reservation.php`, `edit-reservation-summary.php`, `update-reservation.php`, `cancel-reservation.php`, `process-cancellation.php`, `cancellation-confirmation.php`; `vehicle-management/vehicle-add.php`, `vehicle-update.php`, `vehicle-delete.php`; `notification-management/notification-delete.php` |
| Not directly browsable | `includes/*` (except `session.php`), every `*-data.php` and `*-form-fields.php`, `reservation-management/reservation-summary-card.php` |

Row-level rules: drivers only see, edit, or cancel reservations, vehicles,
and notifications whose `UserID` (or reservation's `UserID`) matches their
account. Lot Managers only edit or delete their own lots (`ManagerID`) and only
see reservations, notifications, and report data for the lots they manage.
Opening someone else's record redirects to `security/unauthorized.php`. Every
POST form uses `csrf_field()` / `csrf_verify()`.

### Temporary local connection example

Create `db/connection.php` locally (do not commit
your temporary version). Replace the local database name and credentials as
needed:

```php
<?php
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=smartpark;charset=utf8mb4',
    'smartpark_user',
    'local-development-password',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
```

In a Codespace with Docker available, a local MySQL server can be started with
the official MySQL image. Choose a new local root password before starting it:

```bash
docker run --name smartpark-mysql --detach \
  --env MYSQL_ROOT_PASSWORD='choose-a-local-password' \
  --env MYSQL_DATABASE=smartpark \
  --env MYSQL_USER=smartpark_user \
  --env MYSQL_PASSWORD=local-development-password \
  --publish 127.0.0.1:3306:3306 \
  mysql:8.4
```

Wait for MySQL to finish initializing, then load the users table with:

```bash
docker exec -i smartpark-mysql sh -c \
  'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" smartpark' < security/users.sql
```

Install/enable the PHP `pdo_mysql` and `mbstring` extensions if `php -m` does not list them. The
temporary connection example can then use host `127.0.0.1`, database `smartpark`,
user `smartpark_user`, and the local password you configured.

### GitHub Codespaces setup

If the default PHP installation lacks the required extensions, use the following commands where PHP 8.3 packages are available:

```bash
sudo apt-get update
sudo apt-get install -y php8.3-cli php8.3-mysql php8.3-mbstring
/usr/bin/php8.3 -m | grep -E "pdo_mysql|mbstring"
/usr/bin/php8.3 -S 0.0.0.0:8000
```

Open forwarded port 8000 in your browser and navigate to `/login.php`.

## Final Project Documentation

- [Final Project Documentation (Word)](assignment-files/SmartPark_Final_Project_Documentation.docx)
- [Blank CRUD Testing Checklist (Word)](assignment-files/SmartPark_Blank_CRUD_Checklist.docx)

The completed CRUD testing checklist will be added following final testing.
