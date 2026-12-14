# Alert Maintenance System
### Machine Maintenance Alert Management System — NEXORA interface (Light theme)

A complete local web application for industrial machine maintenance: plants, machines, maintenance schedules, automatic alerts, technician assignments, work orders, activity history, notifications, and reports.

## Complete submission package

[Download the complete ZIP — report, SQL with demo values, frontend, presentation, ERD and screenshots](https://github.com/huzaifamunir206-star/nexora-machine-maintenance-system/releases/tag/v1.1.0)

Built with **core PHP 8 + PDO + MySQL 8.0**, **Bootstrap 5**, custom CSS and **Chart.js**. No XAMPP, Apache bundle, Laravel, React, Node.js, MongoDB, IoT, sensors, or AI.

## Design & interface highlights

- **Light NEXORA interface** — off-white surfaces, white cards, forest-green accent and subtle neutral borders, with a permanent sidebar, live readiness ring, daily workflows and real MySQL charts.
- **Enhanced ERD (crow's foot notation)** — 10 entities, 21 foreign-key constraints and 5 logical domains: [docs/machine_maintenance_eerd.png](docs/machine_maintenance_eerd.png) and [docs/machine_maintenance_eerd.svg](docs/machine_maintenance_eerd.svg).
- **Relational schema diagram** — ERD converted to 10 InnoDB tables with PK/FK references: [docs/machine_maintenance_relational_schema.png](docs/machine_maintenance_relational_schema.png) and [docs/machine_maintenance_relational_schema.svg](docs/machine_maintenance_relational_schema.svg).
- **Screenshots** — login, dashboard, alerts, work order detail, reports, schedules, machines, work orders and history in [docs/screenshots](docs/screenshots).

---

## 1. What is included

- Secure login with four roles: **Admin, Manager, Technician, Viewer**
- Live dashboard with database-backed statistics and charts
- Plant, machine type, machine and maintenance type management
- Maintenance schedules with frequency, reminder window and next due date
- Automatic alert generation:
  - upcoming maintenance
  - due today
  - overdue
- Manual alerts
- Duplicate prevention at the database and service level
- Alert acknowledgement and dismissal
- Work order creation from an alert or schedule
- Technician assignment
- Work order lifecycle: assigned → in progress → on hold → completed/cancelled
- Append-only maintenance activities and history
- Automatic schedule rollover and alert resolution on completion
- In-app notifications with unread count
- Maintenance reports, analytics, CSV export and print view
- Admin user management and self-service password change
- PHP CLI alert generator for Windows Task Scheduler
- Non-destructive MySQL installer

---

## 2. Technology

| Layer | Technology |
|---|---|
| Database | MySQL 8.0 Community Edition (tested on 8.0.46) |
| Database tool | MySQL Workbench 8.0 CE |
| Backend | Core PHP 8.4 (compatible with PHP 8.2+) |
| Data access | PDO, prepared statements, transactions |
| Frontend | HTML5, CSS3, Bootstrap 5.3.8, JavaScript |
| Charts | Chart.js 4.5.0 |
| Icons/fonts | Bootstrap Icons 1.13.1, Inter, Space Grotesk — all local |
| Server | PHP built-in development server |
| Automation | PHP CLI + Windows Task Scheduler |

All frontend assets are stored locally under `public/assets`, so the app works without internet access during a presentation.

---

## 3. Requirements

- Windows (the project was built and tested on Windows)
- MySQL 8.0 Community Server running locally
- MySQL Workbench 8.0 (for inspecting/executing SQL)
- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl` and `intl`
- A modern browser

If PHP is not installed, install a standalone PHP Windows zip from `https://windows.php.net/download/`, extract it (for example to `C:\php`), enable the extensions above in `php.ini`, and add `C:\php` to PATH. **Do not use XAMPP.**

This development environment already has:

- PHP 8.4.28 at `C:\php\php.exe`
- MySQL 8.0.46 service `MySQL80`
- MySQL Workbench 8.0

---

## 4. Quick start

Open PowerShell in the project folder:

```powershell
cd "C:\Users\AGC\Desktop\Database system final project"
```

### Step 1 — Connect the database

```powershell
php bin\setup.php
```

The installer asks for:

- MySQL host and port (defaults: `127.0.0.1`, `3306`)
- database name (default: `machine_maintenance_alerts`)
- MySQL administrator user/password (for example `root`)
- application MySQL user (default: `mma_app`)
- first application administrator username, email and password

It then:

1. Creates the database if it does not exist.
2. Applies `database/01_schema.sql` non-destructively.
3. Applies the two views and reference data.
4. Creates a least-privilege `mma_app` MySQL user.
5. Writes `config/config.local.php`.
6. Creates the first Admin account.
7. Optionally loads demo data.

Existing tables and records are **never dropped**.

### Step 2 — Start the application

```powershell
php -S 127.0.0.1:8000 -t public public/router.php
```

Or use the helper:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\start-server.ps1
```

If port 8000 is already used by another local project, the helper automatically selects 8080 or the next free port. You can also force a port:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\start-server.ps1 -Port 8080
```

Open:

```text
http://127.0.0.1:8000
```

### Step 3 — Sign in

Use the Admin account created by the installer.

If you loaded demo data, you can also sign in with:

| Role | Username | Password |
|---|---|---|
| Manager | `manager` | `Manager@12345` |
| Technician | `tech1` | `Tech@12345` |
| Technician | `tech2` | `Tech@12345` |
| Viewer | `viewer` | `Viewer@12345` |

The `admin` demo account is only created with the password `Admin@12345` when the demo seeder creates a brand-new admin. If you created the admin through `bin\setup.php`, use the password you entered there. Change all demo passwords before using the project outside a local demonstration.

---

## 5. Manual MySQL Workbench setup

If you prefer to run the SQL yourself instead of using `bin/setup.php`:

1. Open MySQL Workbench and connect to the local MySQL 8.0 server.
2. Open and execute `database/01_schema.sql`.
3. Execute `database/02_views.sql`.
4. Execute `database/03_reference_seed.sql`.
5. Execute `database/99_verify.sql` and confirm:
   - 10 tables
   - 2 views
   - foreign keys present
   - `SCHEMA CHECK` output
6. Create the application MySQL user using `database/05_db_user.example.sql` after replacing `<STRONG_PASSWORD>`.
7. Copy the local configuration template:

```powershell
Copy-Item config\config.example.php config\config.local.php
```

8. Edit `config/config.local.php` with the MySQL host, port, database, app user and password.
9. Create an Admin account:

```powershell
php bin\create_user.php
```

10. Start the server.

The original SQL file in Downloads contains `DROP TABLE` statements. **Do not run it again** against a live database. The scripts in `database/` are the safe versions.

For the class submission, `database/Alert_Maintenance_System_Complete_Install.sql` is a single fresh-install script with all demo values and real password hashes. It also contains `DROP TABLE` statements, so use it only on an empty/development database.

---

## 6. Automatic alerts

### Generation rules

For every ACTIVE schedule, the alert service checks `next_due_date`:

| Condition | Alert type | Priority |
|---|---|---|
| due date is within the schedule reminder window | `UPCOMING_MAINTENANCE` | MEDIUM |
| due date is today | `MAINTENANCE_DUE` | HIGH |
| due date is before today | `OVERDUE_MAINTENANCE` | CRITICAL |

One alert is maintained per schedule due cycle. As the cycle moves from upcoming to due to overdue, the same alert is escalated instead of duplicated. The database unique key `(schedule_id, due_date, alert_type)` is the final safety net.

Resolved or dismissed alerts suppress the current due cycle. Completing the linked work order rolls the schedule forward and creates a fresh cycle.

### Run manually

```powershell
php bin\generate_alerts.php
php bin\generate_alerts.php --dry-run --verbose
```

The CLI uses a lock file so two runs cannot overlap. The app also has a **Run alert scan** button for Admin/Manager users on the Alerts page.

### Windows Task Scheduler

Create a daily task:

- **Program/script:** `C:\php\php.exe`
- **Add arguments:** `"C:\Users\AGC\Desktop\Database system final project\bin\generate_alerts.php"`
- **Start in:** `C:\Users\AGC\Desktop\Database system final project`
- **Trigger:** Daily at 06:00 (or your preferred time)

Or register it with PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\register-alert-task.ps1 -Time "06:00"
```

Run once manually from Task Scheduler to confirm the task completes. The generator writes a summary to `storage/logs/app.log` and exits with code `1` if any schedule errored.

---

## 7. Role permissions

| Capability | Admin | Manager | Technician | Viewer |
|---|---|---|---|---|
| Dashboard, machine/schedule/alert/report viewing | Yes | Yes | Yes | Yes |
| Manage plants, machine types, machines, maintenance types | Yes | Yes | No | No |
| Create/edit/pause/resume/cancel schedules | Yes | Yes | No | No |
| Create manual alerts | Yes | Yes | No | No |
| Acknowledge alerts | Yes | Yes | Assigned work only | No |
| Create and assign work orders | Yes | Yes | No | No |
| Start/hold/resume/complete own work order | Yes | Yes | Assigned only | No |
| Add activities | Yes | Yes | Assigned only | No |
| Cancel work orders | Yes | Yes | No | No |
| Reports | Yes | Yes | Own workload | Yes |
| Manage user accounts | Yes | No | No | No |
| Change own password | Yes | Yes | Yes | Yes |

There is no self-registration. Admin creates accounts.

---

## 8. Key workflows

### Alert → work order → completion

1. A schedule enters its reminder window, becomes due, or becomes overdue.
2. The alert service creates or escalates an alert.
3. Admin/Manager opens the alert and creates a work order.
4. The work order is assigned to an active Technician.
5. The technician starts work. The machine status becomes `MAINTENANCE`.
6. The technician records notes, inspections, repairs and time.
7. Completion requires notes and runs in one transaction:
   - inserts a `COMPLETION` activity
   - marks the work order completed
   - updates `last_maintenance_date`
   - calculates the next due date from the schedule frequency
   - resolves the linked alert
   - returns the machine to `OPERATIONAL` when no other active work order exists
   - notifies the creator and managers

### Cancelling a work order

A cancelled work order reopens its linked alert and unlinks it so a replacement work order can be created. Cancelling a schedule is blocked while an active work order exists.

### Editing a schedule

Changing the next due date is blocked while open alerts exist, preventing stale alerts. Critical changes are blocked while an active work order exists.

---

## 9. Project structure

```text
app/
  Core/          PDO, auth, CSRF, router, session, validation, view, logging
  Controllers/   Thin HTTP controllers
  Repositories/  Prepared SQL queries
  Services/      Alert, schedule, work-order and notification business rules
  Middleware/    (reserved; role checks are enforced by the router)
  Views/         Server-rendered PHP templates
  bootstrap.php  Autoloader, config, session and database bootstrap
  routes.php     Route table with role requirements
bin/
  setup.php             Non-destructive MySQL installer
  create_user.php       Create one application user
  seed_demo.php         Optional idempotent demo data
  generate_alerts.php   CLI alert generator
  verify_schema.php     Read-only schema verification
config/
  config.php            Loads defaults + local overrides + env overrides
  config.example.php    Committed template
  config.local.php      Real credentials (gitignored)
database/
  01_schema.sql         Safe schema
  02_views.sql          Reporting views
  03_reference_seed.sql Reference data
  05_db_user.example.sql
  99_verify.sql
public/
  index.php             Front controller
  router.php            PHP built-in server routing helper
  assets/               Local Bootstrap, Bootstrap Icons, Chart.js, fonts, app CSS/JS
scripts/
  start-server.ps1
  start-server.bat
  register-alert-task.ps1
storage/
  logs/
  sessions/
  locks/
docs/
  TEST_PLAN.md
  USER_GUIDE.md
  SCHEMA_REVIEW.md
```

Only `public/` is web-accessible. Database credentials are in `config/config.local.php`, outside the web root.

---

## 10. Security and data integrity

- PDO prepared statements for all user input.
- Password hashing with `password_hash()`; verification with `password_verify()`.
- Session authentication with ID regeneration on login.
- Role-based route authorization on the server, not just hidden buttons.
- CSRF token required for every state-changing POST, including login and logout.
- Server-side validation for every form.
- Output escaping through `e()`.
- Login throttling in the session after repeated failures.
- Security headers including CSP, `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy`.
- Database transactions for alert escalation, work-order creation, completion, cancellation and schedule rollover.
- Append-only maintenance activity history.
- No hard deletes for machines/schedules/work orders with history.
- Least-privilege MySQL application user in the recommended setup.
- Credentials excluded from version control.

---

## 11. Testing

Run:

```powershell
php bin\verify_schema.php
php bin\generate_alerts.php --dry-run --verbose
```

See `docs/TEST_PLAN.md` for the full test matrix and results.

The project was tested against an isolated MySQL 8.0.46 instance with the complete schema and demo data. The following were verified:

- all 10 tables and 2 views
- 21 foreign keys and unique constraints
- login, invalid login, inactive account blocking
- Admin/Manager/Technician/Viewer route permissions
- CSRF rejection (HTTP 419)
- plant, machine type, maintenance type and machine CRUD
- schedule creation, alert generation, duplicate prevention
- alert acknowledge, dismiss, blocking dismissal with an active work order
- work order creation from alert, start, activity, completion
- schedule rollover, alert resolution, machine status restoration
- notifications and unread counts
- CSV export with UTF-8 BOM
- setup-required page and installer

---

## 12. Troubleshooting

### “Database credentials are not configured”

Run:

```powershell
php bin\setup.php
```

### “SQLSTATE[HY000] [1045] Access denied”

The MySQL username/password in `config/config.local.php` is wrong, or the app user was not created with the right grants. Re-run `php bin\setup.php` or create the user with `database/05_db_user.example.sql`.

### “SQLSTATE[HY000] [2002] Connection refused”

The MySQL server is not running. Start the `MySQL80` Windows service (Services → MySQL80 → Start) or use MySQL Workbench to confirm the connection.

### PHP is not recognized

Use the full path:

```powershell
C:\php\php.exe -S 127.0.0.1:8000 -t public public/router.php
```

Or add `C:\php` to PATH and open a new terminal.

### Automatic alerts do not appear

- Confirm the schedule status is `ACTIVE`.
- Confirm `next_due_date` is within the reminder window or in the past.
- Run the CLI or the **Run alert scan** button.
- Check `storage/logs/app.log`.

### Task Scheduler says the task ran but nothing changed

Use the full `php.exe` and script paths, and set **Start in** to the project folder. Test with:

```powershell
php bin\generate_alerts.php --verbose
```

---

## 13. Scope

This project is strictly a **Machine Maintenance Alert Management System**. It does not include sensors, sensor readings, IoT ingestion, AI, machine learning, predictive failure analysis, inventory/parts management, cost accounting, or unrelated features.

The PHP built-in server is intended for local development and university demonstration. For a production deployment, use a proper PHP web server and TLS.
