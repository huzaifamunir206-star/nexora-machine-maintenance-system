<?php

declare(strict_types=1);

namespace App\Repositories;

final class AlertRepository extends Repository
{
    private const JOINS = "
        FROM ALERT a
        JOIN MACHINE m ON m.machine_id = a.machine_id
        JOIN PLANT p ON p.plant_id = m.plant_id
        LEFT JOIN MAINTENANCE_SCHEDULE ms ON ms.schedule_id = a.schedule_id
        LEFT JOIN USER_ACCOUNT ack ON ack.user_id = a.acknowledged_by
        LEFT JOIN USER_ACCOUNT res ON res.user_id = a.resolved_by
        LEFT JOIN USER_ACCOUNT creator ON creator.user_id = a.created_by
        LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.alert_id = a.alert_id
        LEFT JOIN USER_ACCOUNT tech ON tech.user_id = wo.assigned_user_id
    ";

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $total = (int) $this->scalar('SELECT COUNT(*) ' . self::JOINS . ' ' . $where, $params);

        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT a.*, m.machine_name, m.serial_no, p.plant_name,
                    ms.schedule_name, ack.full_name AS acknowledged_by_name,
                    res.full_name AS resolved_by_name, creator.full_name AS created_by_name,
                    wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status,
                    wo.assigned_user_id, tech.full_name AS technician_name
             " . self::JOINS . "
             {$where}
             ORDER BY FIELD(a.alert_status, 'OPEN','ACKNOWLEDGED','IN_PROGRESS','RESOLVED','DISMISSED'),
                      FIELD(a.priority, 'CRITICAL','HIGH','MEDIUM','LOW'),
                      COALESCE(a.due_date, DATE(a.generated_at)) ASC, a.generated_at DESC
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
            $conditions[] = '(a.title LIKE :search OR a.description LIKE :search OR m.machine_name LIKE :search OR m.serial_no LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'OPEN_ALL') {
                $conditions[] = "a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')";
            } else {
                $conditions[] = 'a.alert_status = :status';
                $params['status'] = (string) $filters['status'];
            }
        }
        if (!empty($filters['priority'])) {
            $conditions[] = 'a.priority = :priority';
            $params['priority'] = (string) $filters['priority'];
        }
        if (!empty($filters['type'])) {
            $conditions[] = 'a.alert_type = :type';
            $params['type'] = (string) $filters['type'];
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'a.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['schedule_id'])) {
            $conditions[] = 'a.schedule_id = :schedule_id';
            $params['schedule_id'] = (int) $filters['schedule_id'];
        }
        if (!empty($filters['technician_id'])) {
            $conditions[] = 'wo.assigned_user_id = :technician_id';
            $params['technician_id'] = (int) $filters['technician_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'DATE(a.generated_at) >= :date_from';
            $params['date_from'] = (string) $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'DATE(a.generated_at) <= :date_to';
            $params['date_to'] = (string) $filters['date_to'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT a.*, m.machine_id, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_id, p.plant_name, p.location AS plant_location,
                    ms.schedule_id, ms.schedule_name, ms.frequency_value, ms.frequency_unit,
                    ms.last_maintenance_date, ms.next_due_date, ms.schedule_status,
                    mt.type_name AS maintenance_type,
                    ack.full_name AS acknowledged_by_name,
                    res.full_name AS resolved_by_name,
                    creator.full_name AS created_by_name,
                    wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status,
                    wo.assigned_user_id, tech.full_name AS technician_name
             " . self::JOINS . "
             LEFT JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE a.alert_id = :id",
            ['id' => $id]
        );
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM ALERT WHERE alert_id = :id FOR UPDATE', ['id' => $id]);
    }

    public function findForScheduleDue(int $scheduleId, string $dueDate, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM ALERT
                WHERE schedule_id = :schedule_id AND due_date = :due_date
                  AND alert_type <> \'MANUAL\'
                  AND alert_status NOT IN (\'RESOLVED\',\'DISMISSED\')
                ORDER BY alert_id DESC LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        return $this->fetchOne($sql, ['schedule_id' => $scheduleId, 'due_date' => $dueDate]);
    }

    public function findAnyForScheduleDue(int $scheduleId, string $dueDate): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM ALERT
             WHERE schedule_id = :schedule_id AND due_date = :due_date
               AND alert_type <> \'MANUAL\'
             ORDER BY alert_id DESC LIMIT 1',
            ['schedule_id' => $scheduleId, 'due_date' => $dueDate]
        );
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO ALERT
             (machine_id, schedule_id, created_by, alert_type, title, description,
              priority, alert_status, due_date)
             VALUES
             (:machine_id, :schedule_id, :created_by, :alert_type, :title, :description,
              :priority, :alert_status, :due_date)',
            [
                'machine_id' => $data['machine_id'],
                'schedule_id' => $data['schedule_id'] ?: null,
                'created_by' => $data['created_by'] ?: null,
                'alert_type' => $data['alert_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'alert_status' => $data['alert_status'] ?? 'OPEN',
                'due_date' => $data['due_date'] ?: null,
            ]
        );
        return $this->lastInsertId();
    }

    public function updateStage(int $id, string $type, string $priority, string $title, string $description): void
    {
        $this->execute(
            'UPDATE ALERT
             SET alert_type = :type, priority = :priority, title = :title, description = :description
             WHERE alert_id = :id',
            ['type' => $type, 'priority' => $priority, 'title' => $title, 'description' => $description, 'id' => $id]
        );
    }

    public function acknowledge(int $id, int $userId, string $at): void
    {
        $this->execute(
            "UPDATE ALERT
             SET alert_status = 'ACKNOWLEDGED', acknowledged_by = :user_id, acknowledged_at = :at
             WHERE alert_id = :id AND alert_status IN ('OPEN','ACKNOWLEDGED')",
            ['user_id' => $userId, 'at' => $at, 'id' => $id]
        );
    }

    public function markInProgress(int $id): void
    {
        $this->execute(
            "UPDATE ALERT SET alert_status = 'IN_PROGRESS' WHERE alert_id = :id
             AND alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')",
            ['id' => $id]
        );
    }

    public function resolve(int $id, int $userId, string $at): void
    {
        $this->execute(
            "UPDATE ALERT
             SET alert_status = 'RESOLVED', resolved_by = :user_id, resolved_at = :at
             WHERE alert_id = :id",
            ['user_id' => $userId, 'at' => $at, 'id' => $id]
        );
    }

    public function dismiss(int $id, int $userId, string $at): void
    {
        $this->execute(
            "UPDATE ALERT
             SET alert_status = 'DISMISSED', resolved_by = :user_id, resolved_at = :at
             WHERE alert_id = :id",
            ['user_id' => $userId, 'at' => $at, 'id' => $id]
        );
    }

    public function reopen(int $id): void
    {
        $this->execute(
            "UPDATE ALERT
             SET alert_status = CASE WHEN acknowledged_at IS NULL THEN 'OPEN' ELSE 'ACKNOWLEDGED' END,
                 resolved_by = NULL, resolved_at = NULL
             WHERE alert_id = :id",
            ['id' => $id]
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE ALERT SET alert_status = :status WHERE alert_id = :id', [
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function countOpen(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM ALERT WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')"
        );
    }

    public function countUnacknowledged(): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM ALERT WHERE alert_status = 'OPEN'");
    }

    public function countOpenByPriority(string $priority): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM ALERT
             WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS') AND priority = :priority",
            ['priority' => $priority]
        );
    }

    public function countByPriority(): array
    {
        $rows = $this->fetchAll(
            "SELECT priority, COUNT(*) AS total FROM ALERT
             WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
             GROUP BY priority"
        );
        return array_column($rows, 'total', 'priority');
    }

    public function countByType(): array
    {
        $rows = $this->fetchAll(
            "SELECT alert_type, COUNT(*) AS total FROM ALERT
             WHERE alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')
             GROUP BY alert_type"
        );
        return array_column($rows, 'total', 'alert_type');
    }

    public function countResolvedThisMonth(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM ALERT
             WHERE alert_status = 'RESOLVED'
               AND YEAR(resolved_at) = YEAR(CURDATE())
               AND MONTH(resolved_at) = MONTH(CURDATE())"
        );
    }

    public function recent(int $limit = 6): array
    {
        return $this->fetchAll(
            "SELECT a.*, m.machine_name, m.serial_no, p.plant_name,
                    wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status
             FROM ALERT a
             JOIN MACHINE m ON m.machine_id = a.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.alert_id = a.alert_id
             ORDER BY FIELD(a.alert_status, 'OPEN','ACKNOWLEDGED','IN_PROGRESS','RESOLVED','DISMISSED'),
                      FIELD(a.priority, 'CRITICAL','HIGH','MEDIUM','LOW'), a.generated_at DESC
             LIMIT {$limit}"
        );
    }

    public function forMachine(int $machineId, int $limit = 10): array
    {
        return $this->fetchAll(
            "SELECT a.*, wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status
             FROM ALERT a
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.alert_id = a.alert_id
             WHERE a.machine_id = :id
             ORDER BY a.generated_at DESC
             LIMIT {$limit}",
            ['id' => $machineId]
        );
    }

    public function forSchedule(int $scheduleId): array
    {
        return $this->fetchAll(
            "SELECT a.*, wo.work_order_id AS linked_work_order_id, wo.work_status AS linked_work_status
             FROM ALERT a
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.alert_id = a.alert_id
             WHERE a.schedule_id = :id
             ORDER BY a.due_date DESC, a.generated_at DESC",
            ['id' => $scheduleId]
        );
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM ALERT');
    }

    public function monthlyGenerated(int $months = 6): array
    {
        return $this->fetchAll(
            "SELECT DATE_FORMAT(generated_at, '%Y-%m') AS month, COUNT(*) AS total
             FROM ALERT
             WHERE generated_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL :months MONTH)
             GROUP BY DATE_FORMAT(generated_at, '%Y-%m')
             ORDER BY month",
            ['months' => $months - 1]
        );
    }
}
