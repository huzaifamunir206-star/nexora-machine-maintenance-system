<?php

declare(strict_types=1);

namespace App\Repositories;

final class PlantRepository extends Repository
{
    public function paginate(?string $search, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = 'WHERE p.plant_name LIKE :search OR p.location LIKE :search OR p.contact_no LIKE :search';
            $params['search'] = '%' . trim($search) . '%';
        }

        $total = (int) $this->scalar("SELECT COUNT(*) FROM PLANT p {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM MACHINE m WHERE m.plant_id = p.plant_id) AS machine_count,
                    (SELECT COUNT(*) FROM MACHINE m WHERE m.plant_id = p.plant_id AND m.machine_status = 'OPERATIONAL') AS operational_count
             FROM PLANT p
             {$where}
             ORDER BY p.plant_name
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function all(): array
    {
        return $this->fetchAll(
            'SELECT p.plant_id, p.plant_name, p.location,
                    (SELECT COUNT(*) FROM MACHINE m WHERE m.plant_id = p.plant_id) AS machine_count
             FROM PLANT p ORDER BY p.plant_name'
        );
    }

    public function options(): array
    {
        return $this->fetchAll('SELECT plant_id, plant_name, location FROM PLANT ORDER BY plant_name');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM PLANT WHERE plant_id = :id', ['id' => $id]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO PLANT (plant_name, location, contact_no) VALUES (:name, :location, :contact)',
            ['name' => $data['plant_name'], 'location' => $data['location'], 'contact' => $data['contact_no'] ?: null]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE PLANT SET plant_name = :name, location = :location, contact_no = :contact WHERE plant_id = :id',
            ['name' => $data['plant_name'], 'location' => $data['location'], 'contact' => $data['contact_no'] ?: null, 'id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM PLANT WHERE plant_id = :id', ['id' => $id]);
    }

    public function machineCount(int $id): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM MACHINE WHERE plant_id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM PLANT');
    }
}
