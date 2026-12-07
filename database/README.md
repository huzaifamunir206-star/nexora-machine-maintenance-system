# Database scripts

The application database is **machine_maintenance_alerts**.

## Complete submission script with values

`Alert_Maintenance_System_Complete_Install.sql` is the single-file version prepared for the class submission. It includes the 10 tables, 2 views, real demo password hashes, plants, machines, schedules, alerts, work orders, activities and notifications.

**It starts with `DROP TABLE` statements and is intended only for an empty/development database.** Do not run it against a database containing data you need to keep.

The non-destructive scripts below remain the safe option for an existing database.

## Safe execution order in MySQL Workbench

1. `01_schema.sql` — creates the 10 tables with `CREATE TABLE IF NOT EXISTS`. No `DROP`, no `TRUNCATE`.
2. `02_views.sql` — creates or replaces `vw_open_alerts` and `vw_machine_maintenance_summary`.
3. `03_reference_seed.sql` — upserts plants, machine types and maintenance types. No users.
4. `99_verify.sql` — read-only verification queries. Expected: 10 tables, 2 views.

`05_db_user.example.sql` is an optional template for a least-privilege application MySQL user. Replace the password placeholder before executing it.

## Important

The original file supplied by the project author (`machine_maintenance_alerts.sql` in Downloads) contains `DROP TABLE` statements. It is intended only for a one-time empty-database setup. **Do not run it again against a database that contains data.** The scripts in this folder are the safe, repeatable versions.

## Recommended alternative

Run the interactive installer, which performs the same safe setup and writes the application configuration:

```powershell
php bin\setup.php
```

The installer creates missing tables, replaces the two views, upserts reference data, creates the `mma_app` user, and creates the first administrator. It never drops tables.
