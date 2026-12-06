-- ============================================================
-- DASHBOARD / REPORTING VIEWS
-- Safe to re-run: CREATE OR REPLACE VIEW.
-- ============================================================

USE machine_maintenance_alerts;

CREATE OR REPLACE VIEW vw_open_alerts AS
SELECT
    a.alert_id,
    a.title,
    a.description,
    a.alert_type,
    a.priority,
    a.alert_status,
    a.due_date,
    a.generated_at,
    m.machine_id,
    m.machine_name,
    m.serial_no,
    p.plant_name
FROM ALERT a
JOIN MACHINE m ON m.machine_id = a.machine_id
JOIN PLANT p ON p.plant_id = m.plant_id
WHERE a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS');

CREATE OR REPLACE VIEW vw_machine_maintenance_summary AS
SELECT
    m.machine_id,
    m.machine_name,
    m.serial_no,
    p.plant_name,
    mt.type_name AS machine_type,
    m.machine_status,
    COUNT(DISTINCT CASE
      WHEN a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
      THEN a.alert_id END) AS active_alert_count,
    COUNT(DISTINCT CASE
      WHEN wo.work_status NOT IN ('COMPLETED','CANCELLED')
      THEN wo.work_order_id END) AS pending_work_orders,
    MIN(CASE
      WHEN ms.schedule_status = 'ACTIVE'
      THEN ms.next_due_date END) AS next_maintenance_due
FROM MACHINE m
JOIN PLANT p ON p.plant_id = m.plant_id
JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
LEFT JOIN ALERT a ON a.machine_id = m.machine_id
LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.machine_id = m.machine_id
LEFT JOIN MAINTENANCE_SCHEDULE ms ON ms.machine_id = m.machine_id
GROUP BY
    m.machine_id, m.machine_name, m.serial_no, p.plant_name,
    mt.type_name, m.machine_status;
