<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Repositories\AlertRepository;
use App\Repositories\MaintenanceTypeRepository;
use App\Repositories\MachineRepository;
use App\Repositories\ScheduleRepository;

final class ScheduleService
{
    public function __construct(
        private readonly ScheduleRepository $schedules,
        private readonly MachineRepository $machines,
        private readonly MaintenanceTypeRepository $types,
        private readonly AlertRepository $alerts
    ) {
    }

    public static function make(\PDO $db): self
    {
        return new self(
            new ScheduleRepository($db),
            new MachineRepository($db),
            new MaintenanceTypeRepository($db),
            new AlertRepository($db)
        );
    }

    public function create(array $data, int $userId): int
    {
        $this->validateReferences($data);
        $this->validateFrequency($data);
        $this->validateDates($data);

        return $this->schedules->create([
            'machine_id' => (int) $data['machine_id'],
            'maintenance_type_id' => (int) $data['maintenance_type_id'],
            'created_by' => $userId,
            'schedule_name' => $data['schedule_name'],
            'description' => $data['description'],
            'frequency_value' => $data['frequency_value'] !== '' ? $data['frequency_value'] : null,
            'frequency_unit' => $data['frequency_unit'] ?: null,
            'last_maintenance_date' => $data['last_maintenance_date'] ?: null,
            'next_due_date' => $data['next_due_date'],
            'reminder_days' => (int) $data['reminder_days'],
            'schedule_status' => 'ACTIVE',
        ]);
    }

    public function update(int $scheduleId, array $data): void
    {
        $schedule = $this->schedules->find($scheduleId);
        if ($schedule === null) {
            throw new BusinessException('Maintenance schedule not found.');
        }
        if (in_array($schedule['schedule_status'], ['COMPLETED', 'CANCELLED'], true)) {
            throw new BusinessException('Completed or cancelled schedules cannot be edited.');
        }

        $this->validateReferences($data);
        $this->validateFrequency($data);
        $this->validateDates($data);

        $nextDueChanged = substr((string) $schedule['next_due_date'], 0, 10) !== (string) $data['next_due_date'];
        $criticalChanged = $nextDueChanged
            || (int) $schedule['machine_id'] !== (int) $data['machine_id']
            || (int) $schedule['maintenance_type_id'] !== (int) $data['maintenance_type_id']
            || (string) $schedule['frequency_value'] !== (string) ($data['frequency_value'] ?: '')
            || (string) $schedule['frequency_unit'] !== (string) ($data['frequency_unit'] ?: '');

        if ($criticalChanged && $this->schedules->hasActiveWorkOrder($scheduleId)) {
            throw new BusinessException('This schedule has an active work order. Complete or cancel it before changing the due plan.');
        }

        if ($nextDueChanged && $this->schedules->hasOpenAlerts($scheduleId)) {
            throw new BusinessException('This schedule has open alerts. Resolve or dismiss them before changing the next due date.');
        }

        $this->schedules->update($scheduleId, [
            'machine_id' => (int) $data['machine_id'],
            'maintenance_type_id' => (int) $data['maintenance_type_id'],
            'schedule_name' => $data['schedule_name'],
            'description' => $data['description'],
            'frequency_value' => $data['frequency_value'] !== '' ? $data['frequency_value'] : null,
            'frequency_unit' => $data['frequency_unit'] ?: null,
            'last_maintenance_date' => $data['last_maintenance_date'] ?: null,
            'next_due_date' => $data['next_due_date'],
            'reminder_days' => (int) $data['reminder_days'],
        ]);
    }

    private function validateReferences(array $data): void
    {
        $machine = $this->machines->find((int) $data['machine_id']);
        if ($machine === null) {
            throw new BusinessException('The selected machine could not be found.');
        }
        if ($machine['machine_status'] === 'RETIRED') {
            throw new BusinessException('A retired machine cannot receive new maintenance schedules.');
        }
        if ($this->types->find((int) $data['maintenance_type_id']) === null) {
            throw new BusinessException('The selected maintenance type could not be found.');
        }
    }

    private function validateFrequency(array $data): void
    {
        $value = trim((string) ($data['frequency_value'] ?? ''));
        $unit = trim((string) ($data['frequency_unit'] ?? ''));

        if (($value === '') !== ($unit === '')) {
            throw new BusinessException('Frequency value and frequency unit must both be filled or both be empty.');
        }
        if ($value !== '' && ((int) $value <= 0 || (int) $value > 9999)) {
            throw new BusinessException('Frequency value must be between 1 and 9999.');
        }
        if ($unit !== '' && !in_array($unit, ['DAYS', 'WEEKS', 'MONTHS', 'YEARS'], true)) {
            throw new BusinessException('Frequency unit is invalid.');
        }
    }

    private function validateDates(array $data): void
    {
        if (empty($data['next_due_date'])) {
            throw new BusinessException('The next due date is required.');
        }
        if (!empty($data['last_maintenance_date']) && $data['last_maintenance_date'] > $data['next_due_date']) {
            throw new BusinessException('The next due date cannot be before the last maintenance date.');
        }
        $reminder = (int) ($data['reminder_days'] ?? -1);
        if ($reminder < 0 || $reminder > 365) {
            throw new BusinessException('Reminder days must be between 0 and 365.');
        }
    }

    public function pause(int $id, int $userId): void
    {
        $schedule = $this->schedules->find($id);
        if ($schedule === null) {
            throw new BusinessException('Maintenance schedule not found.');
        }
        if ($schedule['schedule_status'] !== 'ACTIVE') {
            throw new BusinessException('Only active schedules can be paused.');
        }
        $this->schedules->updateStatus($id, 'PAUSED');
    }

    public function resume(int $id, int $userId): void
    {
        $schedule = $this->schedules->find($id);
        if ($schedule === null) {
            throw new BusinessException('Maintenance schedule not found.');
        }
        if ($schedule['schedule_status'] !== 'PAUSED') {
            throw new BusinessException('Only paused schedules can be resumed.');
        }
        $this->schedules->updateStatus($id, 'ACTIVE');
    }

    public function cancel(int $id, int $userId): void
    {
        $schedule = $this->schedules->find($id);
        if ($schedule === null) {
            throw new BusinessException('Maintenance schedule not found.');
        }
        if (!in_array($schedule['schedule_status'], ['ACTIVE', 'PAUSED'], true)) {
            throw new BusinessException('This schedule cannot be cancelled.');
        }
        if ($this->schedules->hasActiveWorkOrder($id)) {
            throw new BusinessException('Cancel or complete the active work order before cancelling this schedule.');
        }

        Database::transaction(function () use ($id, $userId): void {
            $this->schedules->updateStatus($id, 'CANCELLED');

            foreach ($this->alerts->forSchedule($id) as $alert) {
                if (in_array($alert['alert_status'], ['OPEN', 'ACKNOWLEDGED', 'IN_PROGRESS'], true)) {
                    if (!empty($alert['linked_work_order_id']) && !in_array($alert['linked_work_status'], ['COMPLETED', 'CANCELLED'], true)) {
                        continue;
                    }
                    $this->alerts->dismiss((int) $alert['alert_id'], $userId, date('Y-m-d H:i:s'));
                }
            }
        });
    }

    public function rolloverForCompletion(array $schedule, string $completionDate): array
    {
        $scheduleId = (int) $schedule['schedule_id'];

        if (empty($schedule['frequency_value']) || empty($schedule['frequency_unit'])) {
            $this->schedules->updateAfterCompletion($scheduleId, $completionDate, null, true);
            return ['completed' => true, 'next_due' => null];
        }

        $unit = strtoupper((string) $schedule['frequency_unit']);
        $sqlUnit = match ($unit) {
            'DAYS' => 'DAY',
            'WEEKS' => 'WEEK',
            'MONTHS' => 'MONTH',
            'YEARS' => 'YEAR',
            default => null,
        };
        if ($sqlUnit === null) {
            throw new BusinessException('The schedule has an invalid frequency unit.');
        }
        $value = (int) $schedule['frequency_value'];
        if ($value <= 0) {
            throw new BusinessException('The schedule has an invalid frequency value.');
        }

        $stmt = Database::pdo()->prepare("SELECT DATE_ADD(:date, INTERVAL {$value} {$sqlUnit}) AS next_due");
        $stmt->execute(['date' => $completionDate]);
        $nextDue = (string) $stmt->fetchColumn();

        $this->schedules->updateAfterCompletion($scheduleId, $completionDate, $nextDue, false);

        return ['completed' => false, 'next_due' => $nextDue];
    }
}
