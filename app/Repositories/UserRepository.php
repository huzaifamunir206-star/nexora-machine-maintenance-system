<?php

declare(strict_types=1);

namespace App\Repositories;

final class UserRepository extends Repository
{
    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT user_id, username, email, full_name, role, is_active, created_at
             FROM USER_ACCOUNT WHERE user_id = :id',
            ['id' => $id]
        );
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM USER_ACCOUNT WHERE email = :email', ['email' => $email]);
    }

    public function findWithHash(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM USER_ACCOUNT WHERE user_id = :id', ['id' => $id]);
    }

    public function paginate(?string $search, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = 'WHERE username LIKE :search OR email LIKE :search OR full_name LIKE :search';
            $params['search'] = '%' . trim($search) . '%';
        }

        $total = (int) $this->scalar("SELECT COUNT(*) FROM USER_ACCOUNT {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT user_id, username, email, full_name, role, is_active, created_at
             FROM USER_ACCOUNT
             {$where}
             ORDER BY FIELD(role, 'ADMIN','MANAGER','TECHNICIAN','VIEWER'), full_name
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function technicians(bool $activeOnly = true): array
    {
        $where = "role = 'TECHNICIAN'" . ($activeOnly ? ' AND is_active = 1' : '');
        return $this->fetchAll(
            "SELECT user_id, full_name, username, email, is_active
             FROM USER_ACCOUNT WHERE {$where} ORDER BY full_name"
        );
    }

    public function allActive(): array
    {
        return $this->fetchAll(
            'SELECT user_id, full_name, username, email, role
             FROM USER_ACCOUNT WHERE is_active = 1 ORDER BY full_name'
        );
    }

    public function recipientsByRole(string ...$roles): array
    {
        if ($roles === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        return $this->fetchAll(
            "SELECT user_id, full_name, role
             FROM USER_ACCOUNT
             WHERE is_active = 1 AND role IN ({$placeholders})
             ORDER BY full_name",
            $roles
        );
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO USER_ACCOUNT (username, email, password_hash, full_name, role, is_active)
             VALUES (:username, :email, :password_hash, :full_name, :role, :is_active)',
            [
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
                'full_name' => $data['full_name'],
                'role' => $data['role'],
                'is_active' => $data['is_active'] ? 1 : 0,
            ]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->execute(
            'UPDATE USER_ACCOUNT
             SET username = :username, email = :email, full_name = :full_name,
                 role = :role, is_active = :is_active
             WHERE user_id = :id',
            [
                'username' => $data['username'],
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'role' => $data['role'],
                'is_active' => $data['is_active'] ? 1 : 0,
                'id' => $id,
            ]
        );
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->execute('UPDATE USER_ACCOUNT SET password_hash = :hash WHERE user_id = :id', [
            'hash' => $hash,
            'id' => $id,
        ]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->execute('UPDATE USER_ACCOUNT SET is_active = :active WHERE user_id = :id', [
            'active' => $active ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM USER_ACCOUNT WHERE username = :username';
        $params = ['username' => $username];
        if ($excludeId !== null) {
            $sql .= ' AND user_id <> :id';
            $params['id'] = $excludeId;
        }
        return (int) $this->scalar($sql, $params) > 0;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM USER_ACCOUNT WHERE email = :email';
        $params = ['email' => $email];
        if ($excludeId !== null) {
            $sql .= ' AND user_id <> :id';
            $params['id'] = $excludeId;
        }
        return (int) $this->scalar($sql, $params) > 0;
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM USER_ACCOUNT WHERE role = 'ADMIN' AND is_active = 1"
        );
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM USER_ACCOUNT');
    }

    public function countTechnicians(): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM USER_ACCOUNT WHERE role = 'TECHNICIAN' AND is_active = 1"
        );
    }
}
