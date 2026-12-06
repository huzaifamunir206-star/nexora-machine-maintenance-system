<?php

declare(strict_types=1);

namespace App\Repositories;

final class ActivityRepository extends Repository
{
    public function forWorkOrder(int $workOrderId): array
    {
        return $this->fetchAll(
            'SELECT ma.*, u.full_name, u.role
             FROM MAINTENANCE_ACTIVITY ma
             JOIN USER_ACCOUNT u ON u.user_id = ma.user_id
             WHERE ma.work_order_id = :id
             ORDER BY ma.activity_date ASC, ma.activity_id ASC',
            ['id' => $workOrderId]
        );
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MAINTENANCE_ACTIVITY
             (work_order_id, user_id, activity_type, activity_description, time_spent_minutes, activity_date)
             VALUES (:work_order_id, :user_id, :activity_type, :description, :minutes, :activity_date)',
            [
                'work_order_id' => $data['work_order_id'],
                'user_id' => $data['user_id'],
                'activity_type' => $data['activity_type'],
                'description' => $data['activity_description'],
                'minutes' => (int) ($data['time_spent_minutes'] ?? 0),
                'activity_date' => $data['activity_date'] ?? date('Y-m-d H:i:s'),
            ]
        );
        return $this->lastInsertId();
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $joins = 'FROM MAINTENANCE_ACTIVITY ma
                  JOIN MAINTENANCE_WORK_ORDER wo ON wo.work_order_id = ma.work_order_id
                  JOIN MACHINE m ON m.machine_id = wo.machine_id
                  JOIN PLANT p ON p.plant_id = m.plant_id
                  JOIN USER_ACCOUNT u ON u.user_id = ma.user_id';

        $total = (int) $this->scalar("SELECT COUNT(*) {$joins} {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT ma.*, wo.title AS work_order_title, wo.work_status,
                    m.machine_name, m.serial_no, p.plant_name, u.full_name, u.role
             {$joins}
             {$where}
             ORDER BY ma.activity_date DESC, ma.activity_id DESC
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
            $conditions[] = '(ma.activity_description LIKE :search OR wo.title LIKE :search OR m.machine_name LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }
        if (!empty($filters['type'])) {
            $conditions[] = 'ma.activity_type = :type';
            $params['type'] = (string) $filters['type'];
        }
        if (!empty($filters['technician_id'])) {
            $conditions[] = 'ma.user_id = :technician_id';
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
        if (!empty($filters['date_from'])) {
            $conditions[] = 'DATE(ma.activity_date) >= :date_from';
            $params['date_from'] = (string) $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'DATE(ma.activity_date) <= :date_to';
            $params['date_to'] = (string) $filters['date_to'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function recent(int $limit = 8): array
    {
        return $this->fetchAll(
            "SELECT ma.*, wo.title AS work_order_title, m.machine_name, p.plant_name, u.full_name
             FROM MAINTENANCE_ACTIVITY ma
             JOIN MAINTENANCE_WORK_ORDER wo ON wo.work_order_id = ma.work_order_id
             JOIN MACHINE m ON m.machine_id = wo.machine_id
             JOIN PLANT p ON p.plant_id = m.plant_id
             JOIN USER_ACCOUNT u ON u.user_id = ma.user_id
             ORDER BY ma.activity_date DESC
             LIMIT {$limit}"
        );
    }

    public function totalMinutesForWorkOrder(int $workOrderId): int
    {
        return (int) $this->scalar(
            'SELECT COALESCE(SUM(time_spent_minutes), 0) FROM MAINTENANCE_ACTIVITY WHERE work_order_id = :id',
            ['id' => $workOrderId]
        );
    }

    public function forMachine(int $machineId, int $limit = 12): array
    {
        return $this->fetchAll(
            "SELECT ma.*, wo.title AS work_order_title, u.full_name
             FROM MAINTENANCE_ACTIVITY ma
             JOIN MAINTENANCE_WORK_ORDER wo ON wo.work_order_id = ma.work_order_id
             JOIN USER_ACCOUNT u ON u.user_id = ma.user_id
             WHERE wo.machine_id = :id
             ORDER BY ma.activity_date DESC
             LIMIT {$limit}",
            ['id' => $machineId]
        );
    }

    public function countThisMonth(): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY
             WHERE YEAR(activity_date) = YEAR(CURDATE()) AND MONTH(activity_date) = MONTH(CURDATE())'
        );
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY');
    }
}
