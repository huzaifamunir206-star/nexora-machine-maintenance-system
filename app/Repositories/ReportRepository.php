<?php

declare(strict_types=1);

namespace App\Repositories;

final class ReportRepository extends Repository
{
    private const JOINS = "
        FROM MAINTENANCE_WORK_ORDER wo
        JOIN MACHINE m ON m.machine_id = wo.machine_id
        JOIN PLANT p ON p.plant_id = m.plant_id
        JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
        LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
    ";

    private function where(array $filters, string $dateColumn = 'wo.created_at'): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE({$dateColumn}) >= :date_from";
            $params['date_from'] = (string) $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE({$dateColumn}) <= :date_to";
            $params['date_to'] = (string) $filters['date_to'];
        }
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'wo.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }
        if (!empty($filters['maintenance_type_id'])) {
            $conditions[] = 'wo.maintenance_type_id = :maintenance_type_id';
            $params['maintenance_type_id'] = (int) $filters['maintenance_type_id'];
        }
        if (!empty($filters['technician_id'])) {
            $conditions[] = 'wo.assigned_user_id = :technician_id';
            $params['technician_id'] = (int) $filters['technician_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'wo.work_status = :status';
            $params['status'] = (string) $filters['status'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function summary(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_work_orders,
                COALESCE(SUM(CASE WHEN wo.work_status = 'COMPLETED' THEN 1 ELSE 0 END), 0) AS completed_work_orders,
                COALESCE(SUM(CASE WHEN wo.work_status = 'CANCELLED' THEN 1 ELSE 0 END), 0) AS cancelled_work_orders,
                COALESCE(SUM(CASE WHEN wo.work_status NOT IN ('COMPLETED','CANCELLED') THEN 1 ELSE 0 END), 0) AS active_work_orders,
                ROUND(AVG(CASE WHEN wo.completed_at IS NOT NULL
                    THEN TIMESTAMPDIFF(MINUTE, COALESCE(wo.started_at, wo.created_at), wo.completed_at) / 60
                    END), 1) AS avg_completion_hours,
                COALESCE(SUM(CASE WHEN wo.priority = 'CRITICAL' AND wo.work_status NOT IN ('COMPLETED','CANCELLED') THEN 1 ELSE 0 END), 0) AS critical_active,
                COALESCE(SUM(CASE WHEN wo.priority = 'HIGH' AND wo.work_status NOT IN ('COMPLETED','CANCELLED') THEN 1 ELSE 0 END), 0) AS high_active
             " . self::JOINS . " {$where}",
            $params
        );

        $activityStmt = $this->db->prepare(
            "SELECT COUNT(ma.activity_id) AS activity_count,
                    COALESCE(SUM(ma.time_spent_minutes), 0) AS activity_minutes
             FROM MAINTENANCE_ACTIVITY ma
             JOIN MAINTENANCE_WORK_ORDER wo ON wo.work_order_id = ma.work_order_id
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             {$where}"
        );
        $activityStmt->execute($params);
        $activity = $activityStmt->fetch() ?: ['activity_count' => 0, 'activity_minutes' => 0];

        $summary = array_merge($row ?? [], $activity);
        foreach (['total_work_orders','completed_work_orders','cancelled_work_orders','active_work_orders','critical_active','high_active','activity_count','activity_minutes'] as $key) {
            $summary[$key] = (int) ($summary[$key] ?? 0);
        }
        $summary['avg_completion_hours'] = $summary['avg_completion_hours'] !== null
            ? (float) $summary['avg_completion_hours']
            : 0.0;

        return $summary;
    }

    public function workOrders(array $filters, ?int $limit = 100, int $offset = 0): array
    {
        [$where, $params] = $this->where($filters);
        $limitSql = $limit !== null ? "LIMIT " . max(1, $limit) . " OFFSET " . max(0, $offset) : '';

        return $this->fetchAll(
            "SELECT wo.*, m.machine_name, m.serial_no, p.plant_name,
                    mt.type_name AS maintenance_type, tech.full_name AS technician_name,
                    (SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY ma WHERE ma.work_order_id = wo.work_order_id) AS activity_count,
                    (SELECT COALESCE(SUM(ma.time_spent_minutes), 0) FROM MAINTENANCE_ACTIVITY ma
                     WHERE ma.work_order_id = wo.work_order_id) AS total_minutes
             " . self::JOINS . "
             {$where}
             ORDER BY wo.created_at DESC, wo.work_order_id DESC
             {$limitSql}",
            $params
        );
    }

    public function countWorkOrders(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        return (int) $this->scalar('SELECT COUNT(*) ' . self::JOINS . ' ' . $where, $params);
    }

    public function statusBreakdown(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $rows = $this->fetchAll(
            "SELECT wo.work_status, COUNT(*) AS total " . self::JOINS . " {$where} GROUP BY wo.work_status",
            $params
        );
        return array_column($rows, 'total', 'work_status');
    }

    public function priorityBreakdown(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $rows = $this->fetchAll(
            "SELECT wo.priority, COUNT(*) AS total " . self::JOINS . " {$where} GROUP BY wo.priority",
            $params
        );
        return array_column($rows, 'total', 'priority');
    }

    public function monthlyCompletions(array $filters): array
    {
        [$where, $params] = $this->where($filters, 'wo.completed_at');
        $where .= $where === '' ? 'WHERE wo.completed_at IS NOT NULL' : ' AND wo.completed_at IS NOT NULL';

        return $this->fetchAll(
            "SELECT DATE_FORMAT(wo.completed_at, '%Y-%m') AS month, COUNT(*) AS total
             " . self::JOINS . "
             {$where}
             GROUP BY DATE_FORMAT(wo.completed_at, '%Y-%m')
             ORDER BY month",
            $params
        );
    }

    public function maintenanceTypeBreakdown(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        return $this->fetchAll(
            "SELECT mt.type_name, COUNT(wo.work_order_id) AS total
             " . self::JOINS . "
             {$where}
             GROUP BY mt.maintenance_type_id, mt.type_name
             ORDER BY total DESC, mt.type_name",
            $params
        );
    }

    public function technicianWorkload(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        return $this->fetchAll(
            "SELECT tech.user_id, tech.full_name,
                    COUNT(DISTINCT wo.work_order_id) AS total_orders,
                    COUNT(DISTINCT CASE WHEN wo.work_status = 'COMPLETED' THEN wo.work_order_id END) AS completed_orders,
                    COUNT(DISTINCT CASE WHEN wo.work_status NOT IN ('COMPLETED','CANCELLED') THEN wo.work_order_id END) AS active_orders,
                    COALESCE(SUM(act.minutes), 0) AS total_minutes
             " . self::JOINS . "
             LEFT JOIN (
                SELECT work_order_id, SUM(time_spent_minutes) AS minutes
                FROM MAINTENANCE_ACTIVITY GROUP BY work_order_id
             ) act ON act.work_order_id = wo.work_order_id
             {$where}
               " . ($where === '' ? 'WHERE' : 'AND') . " tech.user_id IS NOT NULL
             GROUP BY tech.user_id, tech.full_name
             ORDER BY total_orders DESC, total_minutes DESC",
            $params
        );
    }

    public function machineSummary(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        return $this->fetchAll(
            "SELECT m.machine_id, m.machine_name, m.serial_no, p.plant_name,
                    COUNT(DISTINCT wo.work_order_id) AS total_orders,
                    COUNT(DISTINCT CASE WHEN wo.work_status = 'COMPLETED' THEN wo.work_order_id END) AS completed_orders,
                    MAX(wo.completed_at) AS last_completed_at,
                    COALESCE(SUM(act.minutes), 0) AS total_minutes
             " . self::JOINS . "
             LEFT JOIN (
                SELECT work_order_id, SUM(time_spent_minutes) AS minutes
                FROM MAINTENANCE_ACTIVITY GROUP BY work_order_id
             ) act ON act.work_order_id = wo.work_order_id
             {$where}
             GROUP BY m.machine_id, m.machine_name, m.serial_no, p.plant_name
             ORDER BY completed_orders DESC, total_orders DESC, m.machine_name",
            $params
        );
    }

    public function overdueSchedules(array $filters = []): array
    {
        $conditions = ["ms.schedule_status = 'ACTIVE'", 'ms.next_due_date < CURDATE()'];
        $params = [];
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'ms.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }

        return $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, p.plant_name, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY ms.next_due_date",
            $params
        );
    }

    public function alertsByPriority(array $filters = []): array
    {
        $conditions = ["a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')"];
        $params = [];
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'a.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }

        $rows = $this->fetchAll(
            "SELECT a.priority, COUNT(*) AS total
             FROM ALERT a
             JOIN MACHINE m ON m.machine_id = a.machine_id
             WHERE " . implode(' AND ', $conditions) . "
             GROUP BY a.priority",
            $params
        );
        $result = ['CRITICAL' => 0, 'HIGH' => 0, 'MEDIUM' => 0, 'LOW' => 0];
        foreach ($rows as $row) {
            $result[$row['priority']] = (int) $row['total'];
        }
        return $result;
    }

    public function countOverdueSchedules(array $filters = []): int
    {
        return count($this->overdueSchedules($filters));
    }
}
