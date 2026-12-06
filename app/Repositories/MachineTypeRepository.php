<?php

declare(strict_types=1);

namespace App\Repositories;

final class MachineTypeRepository extends Repository
{
    public function paginate(?string $search, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = 'WHERE mt.type_name LIKE :search OR mt.description LIKE :search';
            $params['search'] = '%' . trim($search) . '%';
        }

        $total = (int) $this->scalar("SELECT COUNT(*) FROM MACHINE_TYPE mt {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT mt.*,
                    (SELECT COUNT(*) FROM MACHINE m WHERE m.machine_type_id = mt.machine_type_id) AS machine_count
             FROM MACHINE_TYPE mt {$where}
             ORDER BY mt.type_name
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM MACHINE_TYPE ORDER BY type_name');
    }

    public function options(): array
    {
        return $this->fetchAll('SELECT machine_type_id, type_name FROM MACHINE_TYPE ORDER BY type_name');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM MACHINE_TYPE WHERE machine_type_id = :id', ['id' => $id]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO MACHINE_TYPE (type_name, description) VALUES (:name, :description)',
            ['name' => $data['type_name'], 'description' => $data['description'] ?: null]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE MACHINE_TYPE SET type_name = :name, description = :description WHERE machine_type_id = :id',
            ['name' => $data['type_name'], 'description' => $data['description'] ?: null, 'id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM MACHINE_TYPE WHERE machine_type_id = :id', ['id' => $id]);
    }

    public function machineCount(int $id): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MACHINE WHERE machine_type_id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MACHINE_TYPE');
    }
}
