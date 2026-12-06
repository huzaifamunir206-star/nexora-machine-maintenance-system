<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Repositories\ActivityRepository;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\MaintenanceTypeRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkOrderRepository;

final class WorkOrderService
{
    public function __construct(
        private readonly WorkOrderRepository $workOrders,
        private readonly MachineRepository $machines,
        private readonly MaintenanceTypeRepository $types,
        private readonly ScheduleRepository $schedules,
        private readonly AlertRepository $alerts,
        private readonly ActivityRepository $activities,
        private readonly UserRepository $users,
        private readonly NotificationService $notifications,
        private readonly ScheduleService $scheduleService
    ) {
    }

    public static function make(\PDO $db): self
    {
        $notifications = new NotificationService(new NotificationRepository($db), new UserRepository($db));

        return new self(
            new WorkOrderRepository($db),
            new MachineRepository($db),
            new MaintenanceTypeRepository($db),
            new ScheduleRepository($db),
            new AlertRepository($db),
            new ActivityRepository($db),
            new UserRepository($db),
            $notifications,
            ScheduleService::make($db)
        );
    }

    public function create(array $data, int $actorId): int
    {
        return Database::transaction(function () use ($data, $actorId): int {
            $machine = $this->machines->find((int) $data['machine_id']);
            if ($machine === null) {
                throw new BusinessException('The selected machine could not be found.');
            }
            if ($machine['machine_status'] === 'RETIRED') {
                throw new BusinessException('A retired machine cannot receive new work orders.');
            }

            $typeId = !empty($data['maintenance_type_id']) ? (int) $data['maintenance_type_id'] : 0;
            $schedule = null;
            $alert = null;
            $alertId = !empty($data['alert_id']) ? (int) $data['alert_id'] : null;
            $scheduleId = !empty($data['schedule_id']) ? (int) $data['schedule_id'] : null;

            if ($alertId !== null) {
                $alert = $this->alerts->findForUpdate($alertId);
                if ($alert === null) {
                    throw new BusinessException('The selected alert could not be found.');
                }
                if (in_array($alert['alert_status'], ['RESOLVED', 'DISMISSED'], true)) {
                    throw new BusinessException('A closed alert cannot be converted into a work order.');
                }
                if ((int) $alert['machine_id'] !== (int) $machine['machine_id']) {
                    throw new BusinessException('The selected alert does not belong to the selected machine.');
                }
                if ($this->workOrders->existsForAlert($alertId)) {
                    throw new BusinessException('This alert already has a work order.');
                }
                if ($alert['schedule_id'] !== null) {
                    $alertScheduleId = (int) $alert['schedule_id'];
                    if ($scheduleId !== null && $scheduleId !== $alertScheduleId) {
                        throw new BusinessException('The selected schedule does not match the alert.');
                    }
                    $scheduleId = $alertScheduleId;
                }
            }

            if ($scheduleId !== null) {
                $schedule = $this->schedules->findForUpdate($scheduleId);
                if ($schedule === null) {
                    throw new BusinessException('The selected maintenance schedule could not be found.');
                }
                if ((int) $schedule['machine_id'] !== (int) $machine['machine_id']) {
                    throw new BusinessException('The selected schedule does not belong to the selected machine.');
                }
                if ($schedule['schedule_status'] !== 'ACTIVE') {
                    throw new BusinessException('Only an active maintenance schedule can generate a new work order.');
                }
                if ($typeId === 0) {
                    $typeId = (int) $schedule['maintenance_type_id'];
                } elseif ($typeId !== (int) $schedule['maintenance_type_id']) {
                    throw new BusinessException('The maintenance type must match the selected schedule.');
                }
            }

            if ($typeId === 0 || $this->types->find($typeId) === null) {
                throw new BusinessException('A valid maintenance type is required.');
            }

            $assignee = null;
            if (!empty($data['assigned_user_id'])) {
                $assignee = $this->users->find((int) $data['assigned_user_id']);
                if ($assignee === null || $assignee['role'] !== 'TECHNICIAN' || (int) $assignee['is_active'] !== 1) {
                    throw new BusinessException('The selected assignee must be an active technician.');
                }
            }

            $title = trim((string) ($data['title'] ?? ''));
            if ($title === '') {
                $title = 'Maintenance — ' . $machine['machine_name'];
            }

            $status = $assignee !== null ? 'ASSIGNED' : 'OPEN';

            $workOrderId = $this->workOrders->create([
                'machine_id' => (int) $machine['machine_id'],
                'maintenance_type_id' => $typeId,
                'schedule_id' => $scheduleId,
                'alert_id' => $alertId,
                'assigned_user_id' => $assignee['user_id'] ?? null,
                'created_by' => $actorId,
                'title' => $title,
                'work_description' => $data['work_description'] ?? null,
                'priority' => $data['priority'] ?? 'MEDIUM',
                'work_status' => $status,
                'scheduled_start' => $this->normalizeDateTime($data['scheduled_start'] ?? null),
            ]);

            if ($alertId !== null) {
                $this->alerts->markInProgress($alertId);
            }

            if ($assignee !== null) {
                $created = $this->workOrders->find($workOrderId);
                if ($created !== null) {
                    $this->notifications->notifyAssignment($created, (int) $assignee['user_id'], $actorId);
                }
            }

            return $workOrderId;
        });
    }

    public function update(int $id, array $data, int $actorId, string $actorRole): void
    {
        if (!in_array($actorRole, ['ADMIN', 'MANAGER'], true)) {
            throw new BusinessException('Only an administrator or manager can edit work order details.');
        }

        Database::transaction(function () use ($id, $data, $actorId): void {
            $workOrder = $this->workOrders->findForUpdate($id);
            if ($workOrder === null) {
                throw new BusinessException('Work order not found.');
            }
            if (in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true)) {
                throw new BusinessException('Completed or cancelled work orders cannot be edited.');
            }

            $assigneeId = !empty($data['assigned_user_id']) ? (int) $data['assigned_user_id'] : null;
            if ($assigneeId !== null) {
                $assignee = $this->users->find($assigneeId);
                if ($assignee === null || $assignee['role'] !== 'TECHNICIAN' || (int) $assignee['is_active'] !== 1) {
                    throw new BusinessException('The selected assignee must be an active technician.');
                }
            }
            if (in_array($workOrder['work_status'], ['IN_PROGRESS', 'ON_HOLD'], true) && $assigneeId === null) {
                throw new BusinessException('An in-progress work order must keep an assigned technician.');
            }

            $this->workOrders->updateCore($id, [
                'title' => $data['title'],
                'work_description' => $data['work_description'] ?? null,
                'priority' => $data['priority'],
                'scheduled_start' => $this->normalizeDateTime($data['scheduled_start'] ?? null),
                'assigned_user_id' => $assigneeId,
            ]);

            if ($workOrder['work_status'] === 'OPEN' && $assigneeId !== null) {
                $this->workOrders->setStatus($id, 'ASSIGNED');
            } elseif ($workOrder['work_status'] === 'ASSIGNED' && $assigneeId === null) {
                $this->workOrders->setStatus($id, 'OPEN');
            }

            $previousAssignee = $workOrder['assigned_user_id'] !== null ? (int) $workOrder['assigned_user_id'] : null;
            if ($assigneeId !== null && $assigneeId !== $previousAssignee) {
                $updated = $this->workOrders->find($id);
                if ($updated !== null) {
                    $this->notifications->notifyAssignment($updated, $assigneeId, $actorId);
                }
            }
        });
    }

    public function start(int $id, int $actorId, string $actorRole): void
    {
        Database::transaction(function () use ($id, $actorId, $actorRole): void {
            $workOrder = $this->workOrders->findForUpdate($id);
            if ($workOrder === null) {
                throw new BusinessException('Work order not found.');
            }
            $this->assertCanOperate($workOrder, $actorId, $actorRole);

            if ($workOrder['work_status'] !== 'ASSIGNED') {
                throw new BusinessException('Only an assigned work order can be started.');
            }
            if ($workOrder['assigned_user_id'] === null) {
                throw new BusinessException('Assign a technician before starting this work order.');
            }

            $this->workOrders->start($id, date('Y-m-d H:i:s'));
            $machine = $this->machines->findForUpdate((int) $workOrder['machine_id']);
            if ($machine !== null && $machine['machine_status'] === 'OPERATIONAL') {
                $this->machines->setStatus((int) $machine['machine_id'], 'MAINTENANCE');
            }

            $this->activities->create([
                'work_order_id' => $id,
                'user_id' => $actorId,
                'activity_type' => 'NOTE',
                'activity_description' => 'Work started.',
                'time_spent_minutes' => 0,
            ]);
        });
    }

    public function hold(int $id, int $actorId, string $actorRole): void
    {
        $workOrder = $this->workOrders->find($id);
        if ($workOrder === null) {
            throw new BusinessException('Work order not found.');
        }
        $this->assertCanOperate($workOrder, $actorId, $actorRole);
        if ($workOrder['work_status'] !== 'IN_PROGRESS') {
            throw new BusinessException('Only an in-progress work order can be placed on hold.');
        }
        $this->workOrders->hold($id);
    }

    public function resume(int $id, int $actorId, string $actorRole): void
    {
        $workOrder = $this->workOrders->find($id);
        if ($workOrder === null) {
            throw new BusinessException('Work order not found.');
        }
        $this->assertCanOperate($workOrder, $actorId, $actorRole);
        if ($workOrder['work_status'] !== 'ON_HOLD') {
            throw new BusinessException('Only a work order on hold can be resumed.');
        }
        $this->workOrders->resume($id);
    }

    public function addActivity(int $id, array $data, int $actorId, string $actorRole): int
    {
        $workOrder = $this->workOrders->find($id);
        if ($workOrder === null) {
            throw new BusinessException('Work order not found.');
        }
        $this->assertCanOperate($workOrder, $actorId, $actorRole);
        if (in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true)) {
            throw new BusinessException('Activities cannot be added to a closed work order.');
        }

        $type = strtoupper((string) ($data['activity_type'] ?? 'NOTE'));
        if (!in_array($type, ['NOTE', 'INSPECTION', 'REPAIR', 'PART_REPLACEMENT'], true)) {
            throw new BusinessException('The activity type is invalid. Completion is recorded automatically.');
        }
        $description = trim((string) ($data['activity_description'] ?? ''));
        if ($description === '') {
            throw new BusinessException('Activity description is required.');
        }
        $minutes = (int) ($data['time_spent_minutes'] ?? 0);
        if ($minutes < 0 || $minutes > 1440) {
            throw new BusinessException('Time spent must be between 0 and 1440 minutes.');
        }

        return $this->activities->create([
            'work_order_id' => $id,
            'user_id' => $actorId,
            'activity_type' => $type,
            'activity_description' => $description,
            'time_spent_minutes' => $minutes,
        ]);
    }

    public function complete(int $id, array $data, int $actorId, string $actorRole): array
    {
        return Database::transaction(function () use ($id, $data, $actorId, $actorRole): array {
            $workOrder = $this->workOrders->findForUpdate($id);
            if ($workOrder === null) {
                throw new BusinessException('Work order not found.');
            }
            $this->assertCanOperate($workOrder, $actorId, $actorRole);
            if (!in_array($workOrder['work_status'], ['IN_PROGRESS', 'ON_HOLD'], true)) {
                throw new BusinessException('Start the work order before completing it.');
            }

            $notes = trim((string) ($data['completion_notes'] ?? ''));
            if (mb_strlen($notes) < 5) {
                throw new BusinessException('Completion notes must be at least 5 characters.');
            }
            $minutes = (int) ($data['time_spent_minutes'] ?? 0);
            if ($minutes < 0 || $minutes > 1440) {
                throw new BusinessException('Time spent must be between 0 and 1440 minutes.');
            }

            $schedule = null;
            $oldDue = null;
            if ($workOrder['schedule_id'] !== null) {
                $schedule = $this->schedules->findForUpdate((int) $workOrder['schedule_id']);
                if ($schedule !== null) {
                    $oldDue = substr((string) $schedule['next_due_date'], 0, 10);
                }
            }

            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');

            $this->activities->create([
                'work_order_id' => $id,
                'user_id' => $actorId,
                'activity_type' => 'COMPLETION',
                'activity_description' => $notes,
                'time_spent_minutes' => $minutes,
                'activity_date' => $now,
            ]);

            $this->workOrders->complete($id, $now);

            $nextDue = null;
            $scheduleCompleted = false;
            if ($schedule !== null && $schedule['schedule_status'] !== 'CANCELLED') {
                $rollover = $this->scheduleService->rolloverForCompletion($schedule, $today);
                $nextDue = $rollover['next_due'];
                $scheduleCompleted = $rollover['completed'];
            }

            if ($workOrder['alert_id'] !== null) {
                $this->alerts->resolve((int) $workOrder['alert_id'], $actorId, $now);
            }

            if ($schedule !== null && $oldDue !== null) {
                foreach ($this->alerts->forSchedule((int) $schedule['schedule_id']) as $alert) {
                    if ($alert['alert_type'] !== 'MANUAL'
                        && substr((string) $alert['due_date'], 0, 10) === $oldDue
                        && in_array($alert['alert_status'], ['OPEN', 'ACKNOWLEDGED', 'IN_PROGRESS'], true)) {
                        $this->alerts->resolve((int) $alert['alert_id'], $actorId, $now);
                    }
                }
            }

            $machine = $this->machines->findForUpdate((int) $workOrder['machine_id']);
            if ($machine !== null
                && $machine['machine_status'] === 'MAINTENANCE'
                && $this->workOrders->countActiveForMachine((int) $machine['machine_id']) === 0) {
                $this->machines->setStatus((int) $machine['machine_id'], 'OPERATIONAL');
            }

            $updated = $this->workOrders->find($id);
            if ($updated !== null) {
                $this->notifications->notifyCompletion($updated, $actorId, $nextDue, $scheduleCompleted);
            }

            return [
                'next_due' => $nextDue,
                'schedule_completed' => $scheduleCompleted,
            ];
        });
    }

    public function cancel(int $id, int $actorId, string $actorRole): void
    {
        if (!in_array($actorRole, ['ADMIN', 'MANAGER'], true)) {
            throw new BusinessException('Only an administrator or manager can cancel a work order.');
        }

        Database::transaction(function () use ($id, $actorId): void {
            $workOrder = $this->workOrders->findForUpdate($id);
            if ($workOrder === null) {
                throw new BusinessException('Work order not found.');
            }
            if (in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true)) {
                throw new BusinessException('This work order is already closed.');
            }

            if ($workOrder['alert_id'] !== null) {
                $this->workOrders->unlinkAlert($id);
                $this->alerts->reopen((int) $workOrder['alert_id']);
            }

            $this->workOrders->cancel($id);
            $this->activities->create([
                'work_order_id' => $id,
                'user_id' => $actorId,
                'activity_type' => 'NOTE',
                'activity_description' => 'Work order cancelled.',
                'time_spent_minutes' => 0,
            ]);

            $machine = $this->machines->findForUpdate((int) $workOrder['machine_id']);
            if ($machine !== null
                && $machine['machine_status'] === 'MAINTENANCE'
                && $this->workOrders->countActiveForMachine((int) $machine['machine_id']) === 0) {
                $this->machines->setStatus((int) $machine['machine_id'], 'OPERATIONAL');
            }

            $updated = $this->workOrders->find($id);
            if ($updated !== null && (int) $updated['created_by'] !== $actorId) {
                $this->notifications->notifyWorkOrderCancelled($updated, $actorId);
            }
        });
    }

    private function assertCanOperate(array $workOrder, int $actorId, string $actorRole): void
    {
        if (!in_array($actorRole, ['ADMIN', 'MANAGER', 'TECHNICIAN'], true)) {
            throw new BusinessException('You do not have permission to update work orders.');
        }
        if ($actorRole === 'TECHNICIAN' && (int) $workOrder['assigned_user_id'] !== $actorId) {
            throw new BusinessException('You can only update work orders assigned to you.');
        }
    }

    private function normalizeDateTime(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $value = str_replace('T', ' ', trim($value));
        if (strlen($value) === 16) {
            $value .= ':00';
        }
        return substr($value, 0, 19);
    }
}
