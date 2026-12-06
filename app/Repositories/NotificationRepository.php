<?php

declare(strict_types=1);

namespace App\Repositories;

final class NotificationRepository extends Repository
{
    public function create(int $userId, string $title, string $message, ?int $alertId = null, ?int $workOrderId = null): int
    {
        $this->execute(
            'INSERT INTO NOTIFICATION (user_id, alert_id, work_order_id, title, message)
             VALUES (:user_id, :alert_id, :work_order_id, :title, :message)',
            [
                'user_id' => $userId,
                'alert_id' => $alertId,
                'work_order_id' => $workOrderId,
                'title' => $title,
                'message' => mb_substr($message, 0, 500),
            ]
        );
        return $this->lastInsertId();
    }

    public function createMany(array $userIds, string $title, string $message, ?int $alertId = null, ?int $workOrderId = null): int
    {
        $count = 0;
        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            if ($userId > 0) {
                $this->create($userId, $title, $message, $alertId, $workOrderId);
                $count++;
            }
        }
        return $count;
    }

    public function paginate(int $userId, int $page, int $perPage, ?string $filter = null): array
    {
        $where = 'WHERE n.user_id = :user_id';
        $params = ['user_id' => $userId];
        if ($filter === 'unread') {
            $where .= ' AND n.is_read = 0';
        } elseif ($filter === 'read') {
            $where .= ' AND n.is_read = 1';
        }

        $total = (int) $this->scalar("SELECT COUNT(*) FROM NOTIFICATION n {$where}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->fetchAll(
            "SELECT n.*, a.title AS alert_title, wo.title AS work_order_title
             FROM NOTIFICATION n
             LEFT JOIN ALERT a ON a.alert_id = n.alert_id
             LEFT JOIN MAINTENANCE_WORK_ORDER wo ON wo.work_order_id = n.work_order_id
             {$where}
             ORDER BY n.created_at DESC, n.notification_id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function recent(int $userId, int $limit = 6): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM NOTIFICATION
             WHERE user_id = :user_id
             ORDER BY created_at DESC, notification_id DESC
             LIMIT {$limit}",
            ['user_id' => $userId]
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM NOTIFICATION WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => $userId]
        );
    }

    public function markRead(int $notificationId, int $userId): void
    {
        $this->execute(
            'UPDATE NOTIFICATION SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE notification_id = :id AND user_id = :user_id',
            ['id' => $notificationId, 'user_id' => $userId]
        );
    }

    public function markAllRead(int $userId): void
    {
        $this->execute(
            'UPDATE NOTIFICATION SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => $userId]
        );
    }

    public function find(int $id, int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM NOTIFICATION WHERE notification_id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public function count(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM NOTIFICATION WHERE user_id = :user_id', ['user_id' => $userId]);
    }
}
