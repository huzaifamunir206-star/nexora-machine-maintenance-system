<?php

declare(strict_types=1);

namespace App\Repositories;

final class MaintenanceTypeRepository extends Repository
{
    public function paginate(?string $search, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = 'WHERE mt.type_name LIKE :search OR mt.description LIKE :search';
            $params['search'] = '%' . trim($search) . '%';
        }

        $total = (int) $this->scalar("SELECT COUNT(*) FROM MAINTENANCE_TYPE mt {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT mt.*,
                    (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE ms WHERE ms.maintenance_type_id = mt.maintenance_type_id) AS schedule_count,
                    (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER wo WHERE wo.maintenance_type_id = mt.maintenance_type_id) AS work_order_count
             FROM MAINTENANCE_TYPE mt {$where}
             ORDER BY mt.type_name
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM MAINTENANCE_TYPE ORDER BY type_name');
    }

    public function options(): array
    {
        return $this->fetchAll('SELECT maintenance_type_id, type_name FROM MAINTENANCE_TYPE ORDER BY type_name');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM MAINTENANCE_TYPE WHERE maintenance_type_id = :id', ['id' => $id]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MAINTENANCE_TYPE (type_name, description) VALUES (:name, :description)',
            ['name' => $data['type_name'], 'description' => $data['description'] ?: null]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE MAINTENANCE_TYPE SET type_name = :name, description = :description WHERE maintenance_type_id = :id',
            ['name' => $data['type_name'], 'description' => $data['description'] ?: null, 'id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM MAINTENANCE_TYPE WHERE maintenance_type_id = :id', ['id' => $id]);
    }

    public function referenceCount(int $id): int
    {
        return (int) $this->scalar(
            'SELECT (SELECT COUNT(*) FROM MAINTENANCE_SCHEDULE WHERE maintenance_type_id = :id)
                  + (SELECT COUNT(*) FROM MAINTENANCE_WORK_ORDER WHERE maintenance_type_id = :id)',
            ['id' => $id]
        );
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MAINTENANCE_TYPE');
    }
}
