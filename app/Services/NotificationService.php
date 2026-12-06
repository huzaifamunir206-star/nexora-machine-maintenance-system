<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly UserRepository $users
    ) {
    }

    public function notifyRoles(array $roles, string $title, string $message, ?int $alertId = null, ?int $workOrderId = null, array $excludeUserIds = []): int
    {
        $recipients = $this->users->recipientsByRole(...$roles);
        $ids = [];
        foreach ($recipients as $recipient) {
            $id = (int) $recipient['user_id'];
            if (!in_array($id, array_map('intval', $excludeUserIds), true)) {
                $ids[] = $id;
            }
        }
        return $this->notifications->createMany($ids, $title, $message, $alertId, $workOrderId);
    }

    public function notifyAlertStage(array $alert, string $machineName, string $scheduleName, string $dueDate, string $stageLabel, bool $escalated): void
    {
        $priority = $alert['priority'] ?? 'MEDIUM';
        $title = $escalated
            ? 'Maintenance alert escalated to ' . strtolower($stageLabel)
            : 'New ' . strtolower($stageLabel) . ' maintenance alert';

        $message = sprintf(
            '%s: "%s" is %s. Due date: %s.',
            $machineName,
            $scheduleName,
            strtolower($stageLabel),
            format_date($dueDate)
        );

        $this->notifyRoles(
            ['ADMIN', 'MANAGER'],
            $title,
            $message,
            (int) $alert['alert_id']
        );
    }

    public function notifyManualAlert(array $alert, string $machineName, int $actorId): void
    {
        $this->notifyRoles(
            ['ADMIN', 'MANAGER'],
            'Manual maintenance alert raised',
            sprintf('%s: %s', $machineName, $alert['title']),
            (int) $alert['alert_id'],
            null,
            [$actorId]
        );
    }

    public function notifyAssignment(array $workOrder, int $technicianId, int $actorId): void
    {
        if ($technicianId <= 0 || $technicianId === $actorId) {
            return;
        }

        $this->notifications->create(
            $technicianId,
            'Maintenance work assigned',
            sprintf(
                '%s has been assigned to you for %s. Scheduled: %s.',
                $workOrder['title'],
                $workOrder['machine_name'] ?? 'a machine',
                format_datetime($workOrder['scheduled_start'] ?? null, 'not scheduled')
            ),
            isset($workOrder['alert_id']) ? (int) $workOrder['alert_id'] : null,
            (int) $workOrder['work_order_id']
        );
    }

    public function notifyCompletion(array $workOrder, int $actorId, ?string $nextDue, bool $scheduleCompleted): void
    {
        $recipients = [];
        $creatorId = (int) ($workOrder['created_by'] ?? 0);
        if ($creatorId > 0) {
            $recipients[] = $creatorId;
        }

        $managers = $this->users->recipientsByRole('ADMIN', 'MANAGER');
        foreach ($managers as $manager) {
            $recipients[] = (int) $manager['user_id'];
        }

        $recipients = array_values(array_unique(array_filter(
            $recipients,
            static fn (int $id): bool => $id > 0 && $id !== $actorId
        )));

        $nextText = $scheduleCompleted
            ? 'The schedule is now completed.'
            : ($nextDue ? 'Next due date: ' . format_date($nextDue) . '.' : 'No recurring schedule is linked.');

        $message = sprintf(
            '%s for %s was completed. %s',
            $workOrder['title'],
            $workOrder['machine_name'] ?? 'the machine',
            $nextText
        );

        $this->notifications->createMany(
            $recipients,
            'Maintenance work order completed',
            $message,
            isset($workOrder['alert_id']) ? (int) $workOrder['alert_id'] : null,
            (int) $workOrder['work_order_id']
        );
    }

    public function notifyWorkOrderCancelled(array $workOrder, int $actorId): void
    {
        $this->notifications->createMany(
            [(int) $workOrder['created_by']],
            'Maintenance work order cancelled',
            sprintf('%s for %s was cancelled.', $workOrder['title'], $workOrder['machine_name'] ?? 'the machine'),
            isset($workOrder['alert_id']) ? (int) $workOrder['alert_id'] : null,
            (int) $workOrder['work_order_id']
        );
    }
}
