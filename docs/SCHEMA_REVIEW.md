# Database design review

## Scope

The supplied EERD and SQL define exactly 10 entities:

1. `PLANT`
2. `MACHINE_TYPE`
3. `MACHINE`
4. `USER_ACCOUNT`
5. `MAINTENANCE_TYPE`
6. `MAINTENANCE_SCHEDULE`
7. `ALERT`
8. `MAINTENANCE_WORK_ORDER`
9. `MAINTENANCE_ACTIVITY`
10. `NOTIFICATION`

No additional entity was introduced. The application does not store sensor readings, IoT payloads, AI scores, predictions or unrelated data.

## Verdict

The schema is structurally sound and faithful to the EERD:

- all 10 tables are present
- primary keys and foreign keys match the design
- the 1:N relationships are enforced
- `MAINTENANCE_WORK_ORDER.alert_id` is unique and nullable, giving the intended 1:0..1 alert-to-work-order relationship
- all delete behaviour preserves history (`RESTRICT` or `SET NULL`; no cascading deletes)
- the schedule frequency `CHECK` constraint is valid in MySQL 8.0.16+
- `utf8mb4_0900_ai_ci` is appropriate for MySQL 8.0
- the two reporting views are valid

No structural schema change was required.

## Review notes

### Normalization

The design is effectively 3NF. `next_due_date` is an intentional derived scheduling field maintained transactionally from `last_maintenance_date` and the frequency. It is retained for fast due-date scans and indexed alert generation. It must be updated atomically when a work order completes, which the service layer does.

### EERD consistency

The EERD's `MAINTENANCE_WORK_ORDER.alert_id` is marked `UQ`; the SQL matches. The cardinality label near that relationship describes `1:0..N`, but the unique field makes the schema `1:0..1`. The diagram label should be corrected for exact presentation parity. The database is correct.

The SQL adds several constraints not drawn on the EERD:

- `PLANT` unique `(plant_name, location)`
- `ALERT` unique `(schedule_id, due_date, alert_type)` for automatic-alert duplicate prevention
- the schedule frequency `CHECK`
- reporting/scan indexes

These strengthen integrity and were retained.

### Original SQL file

The supplied `machine_maintenance_alerts.sql` contains `DROP TABLE` statements. It is suitable only for a first-time installation on an empty database. It must not be re-run against a database containing data. The project uses non-destructive scripts under `database/` and the installer `bin/setup.php`.

The original seed users contain the placeholder text `REPLACE_WITH_PHP_PASSWORD_HASH`, which is not a valid password hash. The installer creates a real administrator using `password_hash()` and can replace the placeholder if an existing `admin` account is detected.

### Cross-entity integrity

Separate foreign keys cannot enforce every relationship combination. The following are validated in the service layer inside transactions:

- work-order machine matches its alert and schedule
- work-order maintenance type matches its schedule
- alert schedule belongs to the alert machine
- notification links are valid
- a work order cannot be created twice from the same alert
- a work order cannot start without an assigned technician
- completion requires an in-progress/on-hold order
- a schedule cannot be changed in ways that invalidate open alerts or active work orders

### Alert lifecycle

One alert is maintained per schedule due cycle. It is escalated in place:

```text
UPCOMING_MAINTENANCE → MAINTENANCE_DUE → OVERDUE_MAINTENANCE
```

The unique key `(schedule_id, due_date, alert_type)` prevents duplicate automatic alerts at the database level. Resolved or dismissed alerts suppress that due cycle. Completing the linked work order resolves the cycle and rolls the schedule forward.

### Time handling

The schema mixes `TIMESTAMP` and `DATETIME`. The application sets PHP and the MySQL session to `Asia/Karachi` (UTC+05:00) so “due today” and “overdue” are consistent. The timezone can be changed in `config/config.example.php` or `config/config.local.php`.

### Deletion policy

The application avoids hard deletes for records with history:

- machines → `RETIRED`
- users → `is_active = 0`
- schedules → `PAUSED` / `CANCELLED`
- work orders → `COMPLETED` / `CANCELLED`
- activities → append-only

Plants, machine types and maintenance types have no status column, so deletion is blocked while they are referenced. Adding status columns would change the supplied EERD and was intentionally avoided.

## Result

The supplied database design was preserved. The delivered SQL scripts are the non-destructive operational form of the same 10-entity schema, and the application enforces the cross-table business rules that the relational model alone cannot express.
