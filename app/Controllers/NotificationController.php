<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\NotificationRepository;

final class NotificationController extends BaseController
{
    public function index(): void
    {
        $repo = new NotificationRepository($this->db);
        $filter = (string) $this->request->query('filter', 'all');
        if (!in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }
        $result = $repo->paginate($this->userId(), $this->page(), $this->perPage(), $filter);

        $this->render('notifications/index', [
            'title' => 'Notifications',
            'pageTitle' => 'Notifications',
            'pageSubtitle' => 'Alert and work-order updates for your account',
            'notifications' => $result['items'],
            'pagination' => $result,
            'filter' => $filter,
            'unread' => $repo->unreadCount($this->userId()),
        ]);
    }

    public function markRead(array $params): void
    {
        (new NotificationRepository($this->db))->markRead((int) $params['id'], $this->userId());
        $this->redirect('/notifications');
    }

    public function markAllRead(): void
    {
        (new NotificationRepository($this->db))->markAllRead($this->userId());
        $this->flash('success', 'All notifications marked as read.');
        $this->redirect('/notifications');
    }

    public function apiUnread(): void
    {
        $repo = new NotificationRepository($this->db);
        $recent = $repo->recent($this->userId(), 5);

        $this->json([
            'ok' => true,
            'unread' => $repo->unreadCount($this->userId()),
            'recent' => array_map(static function (array $notification): array {
                return [
                    'id' => (int) $notification['notification_id'],
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'is_read' => (bool) $notification['is_read'],
                    'created_at' => $notification['created_at'],
                    'alert_id' => $notification['alert_id'] !== null ? (int) $notification['alert_id'] : null,
                    'work_order_id' => $notification['work_order_id'] !== null ? (int) $notification['work_order_id'] : null,
                ];
            }, $recent),
        ]);
    }
}
