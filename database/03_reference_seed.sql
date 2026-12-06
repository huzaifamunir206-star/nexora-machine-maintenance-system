-- ============================================================
-- REFERENCE DATA
-- Idempotent: safe to run more than once.
-- No users or password hashes are inserted here.
-- ============================================================

USE machine_maintenance_alerts;

INSERT INTO PLANT (plant_name, location, contact_no) VALUES
('North Plant', 'Industrial Zone A', '+1-555-0100'),
('South Plant', 'Port Industrial Estate', '+1-555-0110'),
('East Plant', 'Technology Park', '+1-555-0120')
ON DUPLICATE KEY UPDATE
  contact_no = VALUES(contact_no);

INSERT INTO MACHINE_TYPE (type_name, description) VALUES
('Compressor', 'Industrial air compressor'),
('Pump', 'Industrial fluid pump'),
('Turbine', 'Industrial turbine'),
('Conveyor', 'Belt-driven material handling conveyor'),
('Cooling Unit', 'Industrial process cooling unit')
ON DUPLICATE KEY UPDATE
  description = VALUES(description);

INSERT INTO MAINTENANCE_TYPE (type_name, description) VALUES
('Preventive', 'Planned routine maintenance'),
('Corrective', 'Maintenance after a fault is reported'),
('Emergency', 'Urgent maintenance requiring immediate attention'),
('Inspection', 'Scheduled inspection and condition check'),
('Calibration', 'Instrument and control calibration')
ON DUPLICATE KEY UPDATE
  description = VALUES(description);
