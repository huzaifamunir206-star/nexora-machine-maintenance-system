<?php

declare(strict_types=1);

namespace App\Repositories;

final class DashboardRepository extends Repository
{
    public function stats(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM MACHINE) AS machines_total,
                (SELECT COUNT(*) FROM MACHINE WHERE machine_status = 'OPERATIONAL') AS machines_operational,
                (SELECT COUNT(*) FROM MACHINE WHERE machine_status = 'MAINTENANCE') AS machines_maintenance,
                (SELECT COUNT(*) FROM MACHINE WHERE machine_status = 'OUT_OF_SERVICE') AS machines_out,
                (SELECT COUNT(*) FROM PLANT) AS plants_total,
                (SELECT COUNT(*) FROM MAINTENANCE_TYPE) AS maintenance_types_total,
                (SELECT COUNT(*) FROM USER_ACCOUNT WHERE role = 'TECHNICIAN' AND is_active = 1) AS technicians_total,
                (SELECT COUNT(*) FROM ALERT WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS open_alerts,
                (SELECT COUNT(*) FROM ALERT WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS') AND priority = 'CRITICAL') AS critical_alerts,
                (SELECT COUNT(*) FROM ALERT WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS') AND priority = 'HIGH') AS high_alerts,
                (SELECT COUNT(*) FROM ALERT WHERE alert_type = 'OVERDUE_MAINTENANCE' AND alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS overdue_alerts,
                (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE schedule_status = 'ACTIVE') AS active_schedules,
                (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE schedule_status = 'ACTIVE' AND next_due_date < CURDATE()) AS overdue_schedules,
                (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE schedule_status = 'ACTIVE' AND next_due_date = CURDATE()) AS due_today_schedules,
                (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE schedule_status = 'ACTIVE' AND next_due_date > CURDATE() AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS upcoming_schedules,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_orders,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status = 'IN_PROGRESS') AS in_progress_work_orders,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status NOT IN ('COMPLETED','CANCELLED') AND assigned_user_id IS NULL) AS unassigned_work_orders,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status = 'COMPLETED' AND YEAR(completed_at) = YEAR(CURDATE()) AND MONTH(completed_at) = MONTH(CURDATE())) AS completed_this_month,
                (SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY WHERE YEAR(activity_date) = YEAR(CURDATE()) AND MONTH(activity_date) = MONTH(CURDATE())) AS activities_this_month,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status = 'COMPLETED' AND DATE(completed_at) = CURDATE()) AS completed_today,
                (SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY WHERE DATE(activity_date) = CURDATE()) AS activities_today,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status = 'ON_HOLD') AS on_hold_work_orders,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status NOT IN ('COMPLETED','CANCELLED') AND DATE(scheduled_start) = CURDATE()) AS scheduled_today,
                (SELECT COUNT(*) FROM ALERT WHERE DATE(generated_at) = CURDATE()) AS alerts_today,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status NOT IN ('COMPLETED','CANCELLED') AND assigned_user_id IS NOT NULL) AS assigned_active_work_orders"
        );

        return array_map(static fn ($value): int => (int) $value, $row ?? []);
    }

    public function alertsByPriority(): array
    {
        $rows = $this->fetchAll(
            "SELECT priority, COUNT(*) AS total
             FROM ALERT
             WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
             GROUP BY priority"
        );
        $result = ['CRITICAL' => 0, 'HIGH' => 0, 'MEDIUM' => 0, 'LOW' => 0];
        foreach ($rows as $row) {
            $result[$row['priority']] = (int) $row['total'];
        }
        return $result;
    }

    public function alertsByType(): array
    {
        $rows = $this->fetchAll(
            "SELECT alert_type, COUNT(*) AS total
             FROM ALERT
             WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
             GROUP BY alert_type"
        );
        $result = [
            'UPCOMING_MAINTENANCE' => 0,
            'MAINTENANCE_DUE' => 0,
            'OVERDUE_MAINTENANCE' => 0,
            'MANUAL' => 0,
        ];
        foreach ($rows as $row) {
            $result[$row['alert_type']] = (int) $row['total'];
        }
        return $result;
    }

    public function workOrdersByStatus(): array
    {
        $rows = $this->fetchAll(
            'SELECT work_status, COUNT(*) AS total FROM MAINTENANCE_WORK_ORDER GROUP BY work_status'
        );
        $result = [
            'OPEN' => 0,
            'ASSIGNED' => 0,
            'IN_PROGRESS' => 0,
            'ON_HOLD' => 0,
            'COMPLETED' => 0,
            'CANCELLED' => 0,
        ];
        foreach ($rows as $row) {
            $result[$row['work_status']] = (int) $row['total'];
        }
        return $result;
    }

    public function monthlyCompletions(int $months = 6): array
    {
        return $this->fetchAll(
            "SELECT DATE_FORMAT(completed_at, '%Y-%m') AS month, COUNT(*) AS total
             FROM MAINTENANCE_WORK_ORDER
             WHERE completed_at IS NOT NULL
               AND completed_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL :months MONTH)
             GROUP BY DATE_FORMAT(completed_at, '%Y-%m')
             ORDER BY month",
            ['months' => $months - 1]
        );
    }

    public function maintenanceTypeSplit(): array
    {
        return $this->fetchAll(
            "SELECT mt.type_name, COUNT(wo.work_order_id) AS total
             FROM MAINTENANCE_TYPE mt
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.maintenance_type_id = mt.maintenance_type_id
             GROUP BY mt.maintenance_type_id, mt.type_name
             ORDER BY total DESC, mt.type_name"
        );
    }

    public function plantDistribution(): array
    {
        return $this->fetchAll(
            "SELECT p.plant_name, COUNT(m.machine_id) AS total
             FROM PLANT p
             LEFT JOIN MACHINE m ON m.plant_id = p.plant_id
             GROUP BY p.plant_id, p.plant_name
             ORDER BY total DESC, p.plant_name"
        );
    }

    public function dailyOperations(int $days = 7): array
    {
        $offset = max(0, min(29, $days - 1));

        return $this->fetchAll(
            "WITH RECURSIVE date_series AS (
                SELECT DATE_SUB(CURDATE(), INTERVAL :offset DAY) AS operation_day
                UNION ALL
                SELECT DATE_ADD(operation_day, INTERVAL 1 DAY)
                FROM date_series
                WHERE operation_day < CURDATE()
             )
             SELECT
                DATE_FORMAT(ds.operation_day, '%a') AS label,
                DATE(ds.operation_day) AS operation_day,
                (SELECT COUNT(*) FROM ALERT a WHERE DATE(a.generated_at) = ds.operation_day) AS alerts,
                (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo WHERE DATE(wo.completed_at) = ds.operation_day) AS completed
             FROM date_series ds
             ORDER BY ds.operation_day",
            ['offset' => $offset]
        );
    }

    public function dailySchedules(int $limit = 4): array
    {
        return $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, p.plant_name,
                    mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.schedule_status = 'ACTIVE'
               AND ms.next_due_date <= CURDATE()
             ORDER BY ms.next_due_date, ms.schedule_name
             LIMIT {$limit}"
        );
    }

    public function recentAlerts(int $limit = 6): array
    {
        return $this->fetchAll(
            "SELECT a.*, m.machine_name, m.serial_no, p.plant_name,
                    wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status
             FROM ALERT a
             JOIN MACHINE m ON m.machine_id = a.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.alert_id = a.alert_id
             ORDER BY FIELD(a.alert_status, 'OPEN','ACKNOWLEDGED','IN_PROGRESS','RESOLVED','DISMISSED'),
                      FIELD(a.priority, 'CRITICAL','HIGH','MEDIUM','LOW'),
                      a.generated_at DESC
             LIMIT {$limit}"
        );
    }

    public function upcomingSchedules(int $limit = 5): array
    {
        return $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, p.plant_name, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.schedule_status = 'ACTIVE'
               AND ms.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             ORDER BY ms.next_due_date, ms.schedule_name
             LIMIT {$limit}"
        );
    }

    public function activeWorkOrders(int $limit = 5): array
    {
        return $this->fetchAll(
            "SELECT wo.*, m.machine_name, p.plant_name, mt.type_name AS maintenance_type,
                    tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             WHERE wo.work_status NOT IN ('COMPLETED','CANCELLED')
             ORDER BY FIELD(wo.work_status, 'IN_PROGRESS','ASSIGNED','OPEN','ON_HOLD'),
                      FIELD(wo.priority, 'CRITICAL','HIGH','MEDIUM','LOW'),
                      COALESCE(wo.scheduled_start, wo.created_at)
             LIMIT {$limit}"
        );
    }

    public function machineOverview(int $limit = 6): array
    {
        return $this->fetchAll(
            "SELECT m.machine_id, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_name, mt.type_name AS machine_type,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.machine_id = m.machine_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS open_alert_count,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.machine_id = m.machine_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
                       AND a.priority IN ('CRITICAL','HIGH')) AS urgent_alert_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.machine_id = m.machine_id
                       AND wo.work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_order_count,
                    (SELECT MIN(ms.next_due_date) FROM MAINTENANCE_SCHEDULE ms
                     WHERE ms.machine_id = m.machine_id AND ms.schedule_status = 'ACTIVE') AS next_due_date
             FROM MACHINE m
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
             ORDER BY urgent_alert_count DESC, FIELD(m.machine_status, 'MAINTENANCE','OUT_OF_SERVICE','OPERATIONAL','RETIRED'),
                      next_due_date ASC, m.machine_name
             LIMIT {$limit}"
        );
    }

    public function technicianWorkload(int $limit = 5): array
    {
        return $this->fetchAll(
            "SELECT u.user_id, u.full_name,
                    SUM(CASE WHEN wo.work_status IN ('OPEN','ASSIGNED','IN_PROGRESS','ON_HOLD') THEN 1 ELSE 0 END) AS active_orders,
                    SUM(CASE WHEN wo.work_status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed_orders
             FROM USER_ACCOUNT u
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.assigned_user_id = u.user_id
             WHERE u.role = 'TECHNICIAN' AND u.is_active = 1
             GROUP BY u.user_id, u.full_name
             ORDER BY active_orders DESC, completed_orders DESC, u.full_name
             LIMIT {$limit}"
        );
    }
}
