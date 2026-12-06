<?php

declare(strict_types=1);

namespace App\Repositories;

final class MachineRepository extends Repository
{
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $total = (int) $this->scalar(
            "SELECT COUNT(*) FROM MACHINE m
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
             {$where}",
            $params
        );

        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT m.*, p.plant_name, p.location AS plant_location, mt.type_name AS machine_type,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.machine_id = m.machine_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS active_alert_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.machine_id = m.machine_id
                       AND wo.work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_order_count,
                    (SELECT MIN(ms.next_due_date) FROM MAINTENANCE_SCHEDULE ms
                     WHERE ms.machine_id = m.machine_id AND ms.schedule_status = 'ACTIVE') AS next_due_date
             FROM MACHINE m
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
             {$where}
             ORDER BY m.machine_name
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
            $conditions[] = '(m.machine_name LIKE :search OR m.serial_no LIKE :search OR p.plant_name LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['plant_id'])) {
            $conditions[] = 'm.plant_id = :plant_id';
            $params['plant_id'] = (int) $filters['plant_id'];
        }
        if (!empty($filters['machine_type_id'])) {
            $conditions[] = 'm.machine_type_id = :machine_type_id';
            $params['machine_type_id'] = (int) $filters['machine_type_id'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'm.machine_status = :status';
            $params['status'] = (string) $filters['status'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT m.*, p.plant_name, p.location AS plant_location, p.contact_no AS plant_contact,
                    mt.type_name AS machine_type,
                    (SELECT COUNT(*) FROM ALERT a
                     WHERE a.machine_id = m.machine_id
                       AND a.alert_status IN ('OPEN','ACKNOWLEDGED','IN_PROGRESS')) AS active_alert_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.machine_id = m.machine_id
                       AND wo.work_status NOT IN ('COMPLETED','CANCELLED')) AS active_work_order_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo
                     WHERE wo.machine_id = m.machine_id AND wo.work_status = 'COMPLETED') AS completed_work_order_count,
                    (SELECT MIN(ms.next_due_date) FROM MAINTENANCE_SCHEDULE ms
                     WHERE ms.machine_id = m.machine_id AND ms.schedule_status = 'ACTIVE') AS next_due_date
             FROM MACHINE m
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
             WHERE m.machine_id = :id",
            ['id' => $id]
        );
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM MACHINE WHERE machine_id = :id FOR UPDATE', ['id' => $id]);
    }

    public function options(bool $includeRetired = false): array
    {
        $where = $includeRetired ? '' : "WHERE m.machine_status <> 'RETIRED'";
        return $this->fetchAll(
            "SELECT m.machine_id, m.machine_name, m.serial_no, m.machine_status,
                    p.plant_name, mt.type_name AS machine_type
             FROM MACHINE m
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN MACHINE_TYPE mt ON mt.machine_type_id = m.machine_type_id
             {$where}
             ORDER BY m.machine_name"
        );
    }

    public function allForFilter(): array
    {
        return $this->fetchAll(
            'SELECT machine_id, machine_name, serial_no FROM MACHINE ORDER BY machine_name'
        );
    }

    public function byPlant(int $plantId): array
    {
        return $this->fetchAll(
            'SELECT machine_id, machine_name, serial_no, machine_status
             FROM MACHINE WHERE plant_id = :id ORDER BY machine_name',
            ['id' => $plantId]
        );
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MACHINE
             (plant_id, machine_type_id, machine_name, serial_no, installation_date, machine_status, notes)
             VALUES (:plant_id, :machine_type_id, :machine_name, :serial_no, :installation_date, :machine_status, :notes)',
            [
                'plant_id' => $data['plant_id'],
                'machine_type_id' => $data['machine_type_id'],
                'machine_name' => $data['machine_name'],
                'serial_no' => $data['serial_no'],
                'installation_date' => $data['installation_date'] ?: null,
                'machine_status' => $data['machine_status'],
                'notes' => $data['notes'] ?: null,
            ]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE MACHINE
             SET plant_id = :plant_id, machine_type_id = :machine_type_id,
                 machine_name = :machine_name, serial_no = :serial_no,
                 installation_date = :installation_date, machine_status = :machine_status,
                 notes = :notes
             WHERE machine_id = :id',
            [
                'plant_id' => $data['plant_id'],
                'machine_type_id' => $data['machine_type_id'],
                'machine_name' => $data['machine_name'],
                'serial_no' => $data['serial_no'],
                'installation_date' => $data['installation_date'] ?: null,
                'machine_status' => $data['machine_status'],
                'notes' => $data['notes'] ?: null,
                'id' => $id,
            ]
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE MACHINE SET machine_status = :status WHERE machine_id = :id', [
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM MACHINE WHERE machine_id = :id', ['id' => $id]);
    }

    public function hasReferences(int $id): bool
    {
        return (int) $this->scalar(
            'SELECT (SELECT COUNT(*) FROM ALERT WHERE machine_id = :id)
                  + (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE machine_id = :id)
                  + (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE machine_id = :id)',
            ['id' => $id]
        ) > 0;
    }

    public function serialExists(string $serial, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM MACHINE WHERE serial_no = :serial';
        $params = ['serial' => $serial];
        if ($excludeId !== null) {
            $sql .= ' AND machine_id <> :id';
            $params['id'] = $excludeId;
        }
        return (int) $this->scalar($sql, $params) > 0;
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MACHINE');
    }

    public function countsByStatus(): array
    {
        $rows = $this->fetchAll(
            'SELECT machine_status, COUNT(*) AS total FROM MACHINE GROUP BY machine_status'
        );
        return array_column($rows, 'total', 'machine_status');
    }

    public function activeWorkOrderCount(int $machineId): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER
             WHERE machine_id = :id AND work_status NOT IN ('COMPLETED','CANCELLED')",
            ['id' => $machineId]
        );
    }

    public function nextDue(int $machineId): ?string
    {
        $value = $this->scalar(
            "SELECT MIN(next_due_date) FROM MAINTENANCE_SCHEDULE
             WHERE machine_id = :id AND schedule_status = 'ACTIVE'",
            ['id' => $machineId]
        );
        return $value === false || $value === null ? null : (string) $value;
    }
}
