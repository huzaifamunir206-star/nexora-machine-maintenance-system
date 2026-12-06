<?php

declare(strict_types=1);

namespace App\Repositories;

final class ScheduleRepository extends Repository
{
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $total = (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             {$where}",
            $params
        );

        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_name, mt.type_name AS maintenance_type,
                    u.full_name AS created_by_name,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.schedule_id = ms.schedule_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS open_alert_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.schedule_id = ms.schedule_id
                       AND wo.work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_order_count
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             JOIN USER_ACCOUNT u ON u.user_id = ms.created_by
             {$where}
             ORDER BY FIELD(ms.schedule_status, 'ACTIVE','PAUSED','COMPLETED','CANCELLED'),
                      ms.next_due_date, ms.schedule_name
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
            $conditions[] = '(ms.schedule_name LIKE :search OR m.machine_name LIKE :search OR m.serial_no LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['machine_id'])) {
            $conditions[] = 'ms.machine_id = :machine_id';
            $params['machine_id'] = (int) $filters['machine_id'];
        }
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'ms.schedule_status = :status';
            $params['status'] = (string) $filters['status'];
        }
        if (!empty($filters['maintenance_type_id'])) {
            $conditions[] = 'ms.maintenance_type_id = :maintenance_type_id';
            $params['maintenance_type_id'] = (int) $filters['maintenance_type_id'];
        }
        if (!empty($filters['due'])) {
            if ($filters['due'] === 'overdue') {
                $conditions[] = "ms.schedule_status = 'ACTIVE' AND ms.next_due_date < CURDATE()";
            } elseif ($filters['due'] === 'today') {
                $conditions[] = "ms.schedule_status = 'ACTIVE' AND ms.next_due_date = CURDATE()";
            } elseif ($filters['due'] === 'upcoming') {
                $conditions[] = "ms.schedule_status = 'ACTIVE' AND ms.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
            }
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT ms.*, m.machine_name, m.serial_no, m.machine_status, m.plant_id,
                    p.plant_name, p.location AS plant_location,
                    mt.type_name AS maintenance_type,
                    u.full_name AS created_by_name,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.schedule_id = ms.schedule_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS open_alert_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.schedule_id = ms.schedule_id
                       AND wo.work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_order_count
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             JOIN USER_ACCOUNT u ON u.user_id = ms.created_by
             WHERE ms.schedule_id = :id",
            ['id' => $id]
        );
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM MAINTENANCE_SCHEDULE WHERE schedule_id = :id FOR UPDATE', ['id' => $id]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MAINTENANCE_SCHEDULE
             (machine_id, maintenance_type_id, created_by, schedule_name, description,
              frequency_value, frequency_unit, last_maintenance_date, next_due_date,
              reminder_days, schedule_status)
             VALUES
             (:machine_id, :maintenance_type_id, :created_by, :schedule_name, :description,
              :frequency_value, :frequency_unit, :last_maintenance_date, :next_due_date,
              :reminder_days, :schedule_status)',
            [
                'machine_id' => $data['machine_id'],
                'maintenance_type_id' => $data['maintenance_type_id'],
                'created_by' => $data['created_by'],
                'schedule_name' => $data['schedule_name'],
                'description' => $data['description'] ?: null,
                'frequency_value' => $data['frequency_value'] !== null ? (int) $data['frequency_value'] : null,
                'frequency_unit' => $data['frequency_unit'] ?: null,
                'last_maintenance_date' => $data['last_maintenance_date'] ?: null,
                'next_due_date' => $data['next_due_date'],
                'reminder_days' => (int) $data['reminder_days'],
                'schedule_status' => $data['schedule_status'] ?? 'ACTIVE',
            ]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE MAINTENANCE_SCHEDULE
             SET machine_id = :machine_id, maintenance_type_id = :maintenance_type_id,
                 schedule_name = :schedule_name, description = :description,
                 frequency_value = :frequency_value, frequency_unit = :frequency_unit,
                 last_maintenance_date = :last_maintenance_date, next_due_date = :next_due_date,
                 reminder_days = :reminder_days
             WHERE schedule_id = :id',
            [
                'machine_id' => $data['machine_id'],
                'maintenance_type_id' => $data['maintenance_type_id'],
                'schedule_name' => $data['schedule_name'],
                'description' => $data['description'] ?: null,
                'frequency_value' => $data['frequency_value'] !== null ? (int) $data['frequency_value'] : null,
                'frequency_unit' => $data['frequency_unit'] ?: null,
                'last_maintenance_date' => $data['last_maintenance_date'] ?: null,
                'next_due_date' => $data['next_due_date'],
                'reminder_days' => (int) $data['reminder_days'],
                'id' => $id,
            ]
        );
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->execute('UPDATE MAINTENANCE_SCHEDULE SET schedule_status = :status WHERE schedule_id = :id', [
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function updateAfterCompletion(int $id, string $completionDate, ?string $nextDue, bool $complete): void
    {
        if ($complete) {
            $this->execute(
                "UPDATE MAINTENANCE_SCHEDULE
                 SET last_maintenance_date = :completed, schedule_status = 'COMPLETED'
                 WHERE schedule_id = :id",
                ['completed' => $completionDate, 'id' => $id]
            );
            return;
        }

        $this->execute(
            'UPDATE MAINTENANCE_SCHEDULE
             SET last_maintenance_date = :completed, next_due_date = :next_due
             WHERE schedule_id = :id',
            ['completed' => $completionDate, 'next_due' => $nextDue, 'id' => $id]
        );
    }

    public function activeForGeneration(): array
    {
        return $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_name, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.schedule_status = 'ACTIVE'
             ORDER BY ms.next_due_date"
        );
    }

    public function dueSoon(int $limit = 5, int $days = 30): array
    {
        return $this->fetchAll(
            "SELECT ms.*, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_name, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.schedule_status = 'ACTIVE'
               AND ms.next_due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
             ORDER BY ms.next_due_date, ms.schedule_name
             LIMIT {$limit}",
            ['days' => $days]
        );
    }

    public function forMachine(int $machineId): array
    {
        return $this->fetchAll(
            "SELECT ms.*, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.machine_id = :id
             ORDER BY FIELD(ms.schedule_status, 'ACTIVE','PAUSED','COMPLETED','CANCELLED'), ms.next_due_date",
            ['id' => $machineId]
        );
    }

    public function activeForMachine(int $machineId): array
    {
        return $this->fetchAll(
            "SELECT ms.*, mt.type_name AS maintenance_type
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.machine_id = :id AND ms.schedule_status = 'ACTIVE'
             ORDER BY ms.next_due_date",
            ['id' => $machineId]
        );
    }

    public function hasOpenAlerts(int $id): bool
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM ALERT
             WHERE schedule_id = :id AND alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')",
            ['id' => $id]
        ) > 0;
    }

    public function hasActiveWorkOrder(int $id): bool
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE schedule_id = :id AND work_status NOT IN ('COMPLETED','CANCELLED')",
            ['id' => $id]
        ) > 0;
    }

    public function options(): array
    {
        return $this->fetchAll(
            "SELECT ms.schedule_id, ms.machine_id, ms.maintenance_type_id, ms.schedule_name,
                    ms.next_due_date, mt.type_name AS maintenance_type,
                    m.machine_name
             FROM MAINTENANCE_SCHEDULE ms
             JOIN MACHINE m ON m.machine_id = ms.machine_id
             JOIN MAINTENANCE_TYPE mt ON mt.maintenance_type_id = ms.maintenance_type_id
             WHERE ms.schedule_status = 'ACTIVE'
             ORDER BY m.machine_name, ms.next_due_date, ms.schedule_name"
        );
    }

    public function countActiveForMachine(int $machineId): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE
             WHERE machine_id = :id AND schedule_status = 'ACTIVE'",
            ['id' => $machineId]
        );
    }

    public function countOverdue(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE
             WHERE schedule_status = 'ACTIVE' AND next_due_date < CURDATE()"
        );
    }

    public function countDueToday(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE
             WHERE schedule_status = 'ACTIVE' AND next_due_date = CURDATE()"
        );
    }

    public function countUpcoming(int $days = 7): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE
             WHERE schedule_status = 'ACTIVE'
               AND next_due_date > CURDATE()
               AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)",
            ['days' => $days]
        );
    }

    public function countsByStatus(): array
    {
        $rows = $this->fetchAll(
            'SELECT schedule_status, COUNT(*) AS total FROM MAINTENANCE_SCHEDULE GROUP BY schedule_status'
        );
        return array_column($rows, 'total', 'schedule_status');
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE');
    }
}
