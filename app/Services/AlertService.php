<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Core\Logger;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\UserRepository;
use DateTimeImmutable;
use Throwable;

final class AlertService
{
    public function __construct(
        private readonly AlertRepository $alerts,
        private readonly ScheduleRepository $schedules,
        private readonly MachineRepository $machines,
        private readonly NotificationService $notifications
    ) {
    }

    public static function make(\PDO $db): self
    {
        return new self(
            new AlertRepository($db),
            new ScheduleRepository($db),
            new MachineRepository($db),
            new NotificationService(new NotificationRepository($db), new UserRepository($db))
        );
    }

    public function generateAutomatic(bool $dryRun = false, bool $verbose = false): array
    {
        $summary = [
            'scanned' => 0,
            'created' => 0,
            'escalated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'events' => [],
        ];

        $today = new DateTimeImmutable('today');
        $schedules = $this->schedules->activeForGeneration();

        foreach ($schedules as $schedule) {
            $summary['scanned']++;
            $stage = $this->determineStage($schedule, $today);

            if ($stage === null) {
                $summary['skipped']++;
                continue;
            }

            $dueDate = substr((string) $schedule['next_due_date'], 0, 10);

            try {
                if ($dryRun) {
                    $existing = $this->alerts->findForScheduleDue((int) $schedule['schedule_id'], $dueDate);
                    $action = $existing === null ? 'create' : ($this->rank($stage['type']) > $this->rank($existing['alert_type']) ? 'escalate' : 'skip');
                    if ($action === 'create') {
                        $summary['created']++;
                    } elseif ($action === 'escalate') {
                        $summary['escalated']++;
                    } else {
                        $summary['skipped']++;
                    }
                    if ($verbose) {
                        $summary['events'][] = ['action' => $action === 'skip' ? 'skipped' : $action, 'schedule' => $schedule['schedule_name'], 'due' => $dueDate, 'type' => $stage['type']];
                    }
                    continue;
                }

                $result = Database::transaction(function () use ($schedule, $stage, $dueDate, $verbose): array {
                    $any = $this->alerts->findAnyForScheduleDue((int) $schedule['schedule_id'], $dueDate);
                    if ($any !== null && in_array($any['alert_status'], ['RESOLVED', 'DISMISSED'], true)) {
                        return ['action' => 'skipped', 'reason' => 'existing resolved/dismissed alert for this due cycle'];
                    }

                    $existing = $this->alerts->findForScheduleDue((int) $schedule['schedule_id'], $dueDate, true);
                    if ($existing !== null) {
                        if ($this->rank($stage['type']) <= $this->rank($existing['alert_type'])) {
                            return ['action' => 'skipped', 'reason' => 'already at this stage or higher'];
                        }

                        $title = $this->title($stage['type'], $schedule['schedule_name']);
                        $description = $this->description($schedule, $stage, $dueDate);
                        $this->alerts->updateStage(
                            (int) $existing['alert_id'],
                            $stage['type'],
                            $stage['priority'],
                            $title,
                            $description
                        );

                        $updated = $this->alerts->find((int) $existing['alert_id']) ?? $existing;
                        $this->notifications->notifyAlertStage(
                            $updated,
                            (string) $schedule['machine_name'],
                            (string) $schedule['schedule_name'],
                            $dueDate,
                            $stage['label'],
                            true
                        );

                        return ['action' => 'escalated', 'alert_id' => (int) $existing['alert_id']];
                    }

                    $title = $this->title($stage['type'], $schedule['schedule_name']);
                    $description = $this->description($schedule, $stage, $dueDate);
                    $alertId = $this->alerts->create([
                        'machine_id' => (int) $schedule['machine_id'],
                        'schedule_id' => (int) $schedule['schedule_id'],
                        'created_by' => null,
                        'alert_type' => $stage['type'],
                        'title' => $title,
                        'description' => $description,
                        'priority' => $stage['priority'],
                        'alert_status' => 'OPEN',
                        'due_date' => $dueDate,
                    ]);

                    $alert = $this->alerts->find($alertId);
                    if ($alert !== null) {
                        $this->notifications->notifyAlertStage(
                            $alert,
                            (string) $schedule['machine_name'],
                            (string) $schedule['schedule_name'],
                            $dueDate,
                            $stage['label'],
                            false
                        );
                    }

                    return ['action' => 'created', 'alert_id' => $alertId];
                });

                if ($result['action'] === 'created') {
                    $summary['created']++;
                } elseif ($result['action'] === 'escalated') {
                    $summary['escalated']++;
                } else {
                    $summary['skipped']++;
                }

                if ($verbose) {
                    $summary['events'][] = ['action' => $result['action'], 'schedule' => $schedule['schedule_name'], 'due' => $dueDate, 'type' => $stage['type'], 'reason' => $result['reason'] ?? null];
                }
            } catch (Throwable $e) {
                $summary['errors']++;
                Logger::error('Automatic alert generation failed for schedule', [
                    'schedule_id' => $schedule['schedule_id'] ?? null,
                    'error' => $e->getMessage(),
                ]);
                if ($verbose) {
                    $summary['events'][] = ['action' => 'error', 'schedule' => $schedule['schedule_name'], 'error' => $e->getMessage()];
                }
            }
        }

        return $summary;
    }

    private function determineStage(array $schedule, DateTimeImmutable $today): ?array
    {
        $due = DateTimeImmutable::createFromFormat('!Y-m-d', substr((string) $schedule['next_due_date'], 0, 10));
        if (!$due) {
            return null;
        }

        if ($due < $today) {
            return ['type' => 'OVERDUE_MAINTENANCE', 'priority' => 'CRITICAL', 'label' => 'Overdue', 'days' => (int) $today->diff($due)->format('%a')];
        }
        if ($due == $today) {
            return ['type' => 'MAINTENANCE_DUE', 'priority' => 'HIGH', 'label' => 'Due today', 'days' => 0];
        }

        $reminderDays = max(0, (int) $schedule['reminder_days']);
        $upcomingBoundary = $today->modify('+' . $reminderDays . ' days');
        if ($due <= $upcomingBoundary) {
            return ['type' => 'UPCOMING_MAINTENANCE', 'priority' => 'MEDIUM', 'label' => 'Upcoming', 'days' => (int) $today->diff($due)->format('%a')];
        }

        return null;
    }

    private function rank(string $type): int
    {
        return match ($type) {
            'OVERDUE_MAINTENANCE' => 3,
            'MAINTENANCE_DUE' => 2,
            'UPCOMING_MAINTENANCE' => 1,
            default => 0,
        };
    }

    private function title(string $type, string $scheduleName): string
    {
        return match ($type) {
            'OVERDUE_MAINTENANCE' => 'Overdue maintenance — ' . $scheduleName,
            'MAINTENANCE_DUE' => 'Maintenance due today — ' . $scheduleName,
            default => 'Upcoming maintenance — ' . $scheduleName,
        };
    }

    private function description(array $schedule, array $stage, string $dueDate): string
    {
        $timing = match ($stage['type']) {
            'OVERDUE_MAINTENANCE' => 'was due ' . $stage['days'] . ' day(s) ago',
            'MAINTENANCE_DUE' => 'is due today',
            default => 'is due in ' . $stage['days'] . ' day(s)',
        };

        return sprintf(
            '%s (%s) at %s — %s maintenance %s. Scheduled due date: %s. Reminder window: %d day(s).',
            $schedule['machine_name'],
            $schedule['serial_no'],
            $schedule['plant_name'],
            $schedule['maintenance_type'],
            $timing,
            format_date($dueDate),
            (int) $schedule['reminder_days']
        );
    }

    public function createManual(array $data, int $actorId): int
    {
        $machine = $this->machines->find((int) $data['machine_id']);
        if ($machine === null) {
            throw new BusinessException('The selected machine could not be found.');
        }

        $scheduleId = !empty($data['schedule_id']) ? (int) $data['schedule_id'] : null;
        if ($scheduleId !== null) {
            $schedule = $this->schedules->find($scheduleId);
            if ($schedule === null) {
                throw new BusinessException('The selected maintenance schedule could not be found.');
            }
            if ((int) $schedule['machine_id'] !== (int) $machine['machine_id']) {
                throw new BusinessException('The selected schedule does not belong to the selected machine.');
            }
        }

        $alertId = $this->alerts->create([
            'machine_id' => (int) $machine['machine_id'],
            'schedule_id' => $scheduleId,
            'created_by' => $actorId,
            'alert_type' => 'MANUAL',
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'alert_status' => 'OPEN',
            'due_date' => $data['due_date'] ?: null,
        ]);

        $alert = $this->alerts->find($alertId);
        if ($alert !== null) {
            $this->notifications->notifyManualAlert($alert, (string) $machine['machine_name'], $actorId);
        }

        return $alertId;
    }

    public function acknowledge(int $alertId, int $actorId, string $actorRole): void
    {
        Database::transaction(function () use ($alertId, $actorId, $actorRole): void {
            $alert = $this->alerts->findForUpdate($alertId);
            if ($alert === null) {
                throw new BusinessException('Alert not found.');
            }
            if (!in_array($alert['alert_status'], ['OPEN', 'ACKNOWLEDGED'], true)) {
                throw new BusinessException('Only an open or acknowledged alert can be acknowledged.');
            }
            if ($actorRole === 'TECHNICIAN') {
                $workOrders = new \App\Repositories\WorkOrderRepository(Database::pdo());
                $linked = $workOrders->findByAlert($alertId);
                if ($linked === null || (int) $linked['assigned_user_id'] !== $actorId) {
                    throw new BusinessException('You can only acknowledge alerts linked to a work order assigned to you.');
                }
            }

            $this->alerts->acknowledge($alertId, $actorId, date('Y-m-d H:i:s'));
        });
    }

    public function dismiss(int $alertId, int $actorId): void
    {
        Database::transaction(function () use ($alertId, $actorId): void {
            $alert = $this->alerts->findForUpdate($alertId);
            if ($alert === null) {
                throw new BusinessException('Alert not found.');
            }
            if (in_array($alert['alert_status'], ['RESOLVED', 'DISMISSED'], true)) {
                throw new BusinessException('This alert is already closed.');
            }

            $linked = $this->alerts->find($alertId);
            if (!empty($linked['linked_work_order_id']) && !in_array($linked['linked_work_status'], ['COMPLETED', 'CANCELLED'], true)) {
                throw new BusinessException('This alert has an active work order and cannot be dismissed.');
            }

            $this->alerts->dismiss($alertId, $actorId, date('Y-m-d H:i:s'));
        });
    }
}
