-- ============================================================
-- OPTIONAL: dedicated application MySQL user
-- Replace <STRONG_PASSWORD> before executing.
-- Run as an administrator in MySQL Workbench.
--
-- The application only needs DML privileges (no DDL). Schema scripts
-- should be run by an administrator in Workbench.
-- ============================================================

CREATE USER IF NOT EXISTS 'mma_app'@'localhost'
  IDENTIFIED BY '<STRONG_PASSWORD>';
CREATE USER IF NOT EXISTS 'mma_app'@'127.0.0.1'
  IDENTIFIED BY '<STRONG_PASSWORD>';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON machine_maintenance_alerts.*
  TO 'mma_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON machine_maintenance_alerts.*
  TO 'mma_app'@'127.0.0.1';

FLUSH PRIVILEGES;
