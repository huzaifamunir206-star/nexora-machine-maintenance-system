<?php

declare(strict_types=1);

namespace App\Repositories;

final class WorkOrderRepository extends Repository
{
    private const JOINS = "
        FROM MAINTENANCE_WORK_ORDER wo
        JOIN MACHINE m ON m.machine_id = wo.machine_id
        JOIN PLANT p ON p.plant_id = m.plant_id
        JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
        LEFT JOIN MAINTENANCE_SCHEDULE ms ON ms.schedule_id = wo.schedule_id
        LEFT JOIN ALERT a ON a.alert_id = wo.alert_id
        LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
        LEFT JOIN USER_ACCOUNT creator ON creator.user_id = wo.created_by
    ";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $total = (int) $this->scalar('SELECT COUNT(*) ' . self::JOINS . ' ' . $where, $params);

        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT wo.*, m.machine_name, m.serial_no, p.plant_name,
                    mt.type_name AS maintenance_type, ms.schedule_name,
                    tech.full_name AS technician_name, creator.full_name AS created_by_name,
                    a.title AS alert_title, a.alert_type, a.priority AS alert_priority,
                    (SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY ma WHERE ma.work_order_id = wo.work_order_id) AS activity_count
             " . self::JOINS . "
             {$where}
             ORDER BY FIELD(wo.work_status, 'IN_PROGRESS','ASSIGNED','OPEN','ON_HOLD','COMPLETED','CANCELLED'),
                      FIELD(wo.priority, 'CRITICAL','HIGH','MEDIUM','LOW'),
                      COALESCE(wo.scheduled_start, wo.created_at) ASC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['search'])) {
            $conditions[] = '(wo.title LIKE :search OR wo.work_description LIKE :search OR m.machine_name LIKE :search OR m.serial_no LIKE :search OR tech.full_name LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'ACTIVE_ALL') {
                $conditions[] = "wo.work_status NOT IN ('COMPLETED','CANCELLED')";
            } else {
                $conditions[] = 'wo.work_status = :status';
                $params['status'] = (string) $filters['status'];
            }
        }
        if (!empty($filters['priority'])) {
            $conditions[] = 'wo.priority = :priority';
            $params['priority'] = (string) $filters['priority'];
        }
        if (!empty($filters['technician_id'])) {
            $conditions[] = 'wo.assigned_user_id = :technician_id';
            $params['technician_id'] = (int) $filters['technician_id'];
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'wo.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['maintenance_type_id'])) {
            $conditions[] = 'wo.maintenance_type_id = :maintenance_type_id';
            $params['maintenance_type_id'] = (int) $filters['maintenance_type_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'DATE(wo.created_at) >= :date_from';
            $params['date_from'] = (string) $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'DATE(wo.created_at) <= :date_to';
            $params['date_to'] = (string) $filters['date_to'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT wo.*, m.machine_name, m.serial_no, m.machine_status, m.plant_id,
                    p.plant_name, p.location AS plant_location,
                    mt.type_name AS maintenance_type, ms.schedule_name, ms.next_due_date,
                    tech.full_name AS technician_name, tech.email AS technician_email,
                    creator.full_name AS created_by_name,
                    a.title AS alert_title, a.description AS alert_description,
                    a.alert_type, a.priority AS alert_priority, a.alert_status,
                    (SELECT COALESCE(SUM(ma.time_spent_minutes), 0) FROM MAINTENANCE_ACTIVITY ma
                     WHERE ma.work_order_id = wo.work_order_id) AS total_minutes,
                    (SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY ma
                     WHERE ma.work_order_id = wo.work_order_id) AS activity_count
             " . self::JOINS . "
             WHERE wo.work_order_id = :id",
            ['id' => $id]
        );
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM MAINTENANCE_WORK_ORDER WHERE work_order_id = :id FOR UPDATE', ['id' => $id]);
    }

    public function findByAlert(int $alertId): ?array
    {
        return $this->fetchOne('SELECT * FROM MAINTENANCE_WORK_ORDER WHERE alert_id = :alert_id', ['alert_id' => $alertId]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MAINTENANCE_WORK_ORDER
             (machine_id, maintenance_type_id, schedule_id, alert_id, assigned_user_id,
              created_by, title, work_description, priority, work_status, scheduled_start)
             VALUES
             (:machine_id, :maintenance_type_id, :schedule_id, :alert_id, :assigned_user_id,
              :created_by, :title, :work_description, :priority, :work_status, :scheduled_start)',
            [
                'machine_id' => $data['machine_id'],
                'maintenance_type_id' => $data['maintenance_type_id'],
                'schedule_id' => $data['schedule_id'] ?: null,
                'alert_id' => $data['alert_id'] ?: null,
                'assigned_user_id' => $data['assigned_user_id'] ?: null,
                'created_by' => $data['created_by'],
                'title' => $data['title'],
                'work_description' => $data['work_description'] ?: null,
                'priority' => $data['priority'],
                'work_status' => $data['work_status'] ?? 'OPEN',
                'scheduled_start' => $data['scheduled_start'] ?: null,
            ]
        );
        return $this->lastInsertId();
    }

    public function updateCore(int $id, array $data): void
    {
        $this->execute(
            'UPDATE MAINTENANCE_WORK_ORDER
             SET title = :title, work_description = :description, priority = :priority,
                 scheduled_start = :scheduled_start, assigned_user_id = :assigned_user_id
             WHERE work_order_id = :id',
            [
                'title' => $data['title'],
                'description' => $data['work_description'] ?: null,
                'priority' => $data['priority'],
                'scheduled_start' => $data['scheduled_start'] ?: null,
                'assigned_user_id' => $data['assigned_user_id'] ?: null,
                'id' => $id,
            ]
        );
    }

    public function setAssignee(int $id, ?int $userId): void
    {
        $this->execute('UPDATE MAINTENANCE_WORK_ORDER SET assigned_user_id = :user_id WHERE work_order_id = :id', [
            'user_id' => $userId,
            'id' => $id,
        ]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE MAINTENANCE_WORK_ORDER SET work_status = :status WHERE work_order_id = :id', [
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function start(int $id, string $at): void
    {
        $this->execute(
            "UPDATE MAINTENANCE_WORK_ORDER
             SET work_status = 'IN_PROGRESS', started_at = COALESCE(started_at, :at)
             WHERE work_order_id = :id",
            ['at' => $at, 'id' => $id]
        );
    }

    public function hold(int $id): void
    {
        $this->execute("UPDATE MAINTENANCE_WORK_ORDER SET work_status = 'ON_HOLD' WHERE work_order_id = :id", ['id' => $id]);
    }

    public function resume(int $id): void
    {
        $this->execute("UPDATE MAINTENANCE_WORK_ORDER SET work_status = 'IN_PROGRESS' WHERE work_order_id = :id", ['id' => $id]);
    }

    public function complete(int $id, string $at): void
    {
        $this->execute(
            "UPDATE MAINTENANCE_WORK_ORDER
             SET work_status = 'COMPLETED', completed_at = :at
             WHERE work_order_id = :id",
            ['at' => $at, 'id' => $id]
        );
    }

    public function cancel(int $id): void
    {
        $this->execute("UPDATE MAINTENANCE_WORK_ORDER SET work_status = 'CANCELLED' WHERE work_order_id = :id", ['id' => $id]);
    }

    public function unlinkAlert(int $id): void
    {
        $this->execute('UPDATE MAINTENANCE_WORK_ORDER SET alert_id = NULL WHERE work_order_id = :id', ['id' => $id]);
    }

    public function existsForAlert(int $alertId): bool
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE alert_id = :id', ['id' => $alertId]) > 0;
    }

    public function activeForMachine(int $machineId): array
    {
        return $this->fetchAll(
            "SELECT wo.*, mt.type_name AS maintenance_type, tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             WHERE wo.machine_id = :id AND wo.work_status NOT IN ('COMPLETED','CANCELLED')
             ORDER BY wo.created_at DESC",
            ['id' => $machineId]
        );
    }

    public function activeForSchedule(int $scheduleId): array
    {
        return $this->fetchAll(
            "SELECT wo.*, tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             WHERE wo.schedule_id = :id AND wo.work_status NOT IN ('COMPLETED','CANCELLED')
             ORDER BY wo.created_at DESC",
            ['id' => $scheduleId]
        );
    }

    public function countActiveForMachine(int $machineId): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE machine_id = :id AND work_status NOT IN ('COMPLETED','CANCELLED')",
            ['id' => $machineId]
        );
    }

    public function countActive(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status NOT IN ('COMPLETED','CANCELLED')"
        );
    }

    public function countInProgress(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE work_status = 'IN_PROGRESS'"
        );
    }

    public function countUnassigned(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE assigned_user_id IS NULL AND work_status NOT IN ('COMPLETED','CANCELLED')"
        );
    }

    public function countCompletedThisMonth(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE work_status = 'COMPLETED'
               AND YEAR(completed_at) = YEAR(CURDATE())
               AND MONTH(completed_at) = MONTH(CURDATE())"
        );
    }

    public function countOverdueScheduled(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE work_status NOT IN ('COMPLETED','CANCELLED')
               AND scheduled_start IS NOT NULL
               AND scheduled_start < NOW()"
        );
    }

    public function countsByStatus(): array
    {
        $rows = $this->fetchAll(
            'SELECT work_status, COUNT(*) AS total FROM MAINTENANCE_WORK_ORDER GROUP BY work_status'
        );
        return array_column($rows, 'total', 'work_status');
    }

    public function recent(int $limit = 6): array
    {
        return $this->fetchAll(
            "SELECT wo.*, m.machine_name, p.plant_name, mt.type_name AS maintenance_type,
                    tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             ORDER BY FIELD(wo.work_status, 'IN_PROGRESS','ASSIGNED','OPEN','ON_HOLD','COMPLETED','CANCELLED'),
                      FIELD(wo.priority, 'CRITICAL','HIGH','MEDIUM','LOW'), wo.created_at DESC
             LIMIT {$limit}"
        );
    }

    public function forMachine(int $machineId, int $limit = 10): array
    {
        return $this->fetchAll(
            "SELECT wo.*, mt.type_name AS maintenance_type, tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             WHERE wo.machine_id = :id
             ORDER BY wo.created_at DESC
             LIMIT {$limit}",
            ['id' => $machineId]
        );
    }

    public function forTechnician(int $userId, int $limit = 10): array
    {
        return $this->fetchAll(
            "SELECT wo.*, m.machine_name, p.plant_name, mt.type_name AS maintenance_type
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             WHERE wo.assigned_user_id = :user_id
               AND wo.work_status NOT IN ('COMPLETED','CANCELLED')
             ORDER BY FIELD(wo.work_status, 'IN_PROGRESS','ASSIGNED','ON_HOLD'),
                      FIELD(wo.priority, 'CRITICAL','HIGH','MEDIUM','LOW'),
                      COALESCE(wo.scheduled_start, wo.created_at)
             LIMIT {$limit}",
            ['user_id' => $userId]
        );
    }

    public function forSchedule(int $scheduleId): array
    {
        return $this->fetchAll(
            "SELECT wo.*, m.machine_name, mt.type_name AS maintenance_type, tech.full_name AS technician_name
             FROM MAINTENANCE_WORK_ORDER wo
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = wo.maintenance_type_id
             LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
             WHERE wo.schedule_id = :id
             ORDER BY wo.created_at DESC",
            ['id' => $scheduleId]
        );
    }

    public function findForReport(int $id): ?array
    {
        return $this->find($id);
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER');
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

    public function technicianWorkload(int $limit = 8): array
    {
        return $this->fetchAll(
            "SELECT u.user_id, u.full_name,
                    COUNT(wo.work_order_id) AS total_orders,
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
