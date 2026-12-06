-- ============================================================
-- READ-ONLY VERIFICATION
-- Run after 01_schema.sql, 02_views.sql and 03_reference_seed.sql.
-- It changes no data.
-- ============================================================

USE machine_maintenance_alerts;

SELECT 'TABLES' AS check_name, COUNT(*) AS found,
       CASE WHEN COUNT(*) = 10 THEN 'PASS' ELSE 'CHECK' END AS result
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'machine_maintenance_alerts'
  AND TABLE_TYPE = 'BASE TABLE';

SELECT 'VIEWS' AS check_name, COUNT(*) AS found,
       CASE WHEN COUNT(*) = 2 THEN 'PASS' ELSE 'CHECK' END AS result
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = 'machine_maintenance_alerts';

SELECT 'FOREIGN_KEYS' AS check_name, COUNT(*) AS found
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'machine_maintenance_alerts'
  AND CONSTRAINT_TYPE = 'FOREIGN KEY';

SELECT 'UNIQUE_CONSTRAINTS' AS check_name, COUNT(*) AS found
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'machine_maintenance_alerts'
  AND CONSTRAINT_TYPE = 'UNIQUE';

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'machine_maintenance_alerts'
  AND TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;

SELECT CONSTRAINT_NAME, TABLE_NAME, REFERENCED_TABLE_NAME
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'machine_maintenance_alerts'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

SELECT CONSTRAINT_NAME, CHECK_CLAUSE
FROM information_schema.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'machine_maintenance_alerts';
