<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Validator;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\MaintenanceTypeRepository;
use App\Repositories\PlantRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\WorkOrderRepository;
use App\Services\ScheduleService;

final class ScheduleController extends BaseController
{
    public function index(): void
    {
        $repo = new ScheduleRepository($this->db);
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'machine_id' => $this->request->query('machine_id', ''),
            'plant_id' => $this->request->query('plant_id', ''),
            'status' => (string) $this->request->query('status', ''),
            'maintenance_type_id' => $this->request->query('maintenance_type_id', ''),
            'due' => (string) $this->request->query('due', ''),
        ];
        $result = $repo->paginate($filters, $this->page(), $this->perPage());

        $this->render('schedules/index', [
            'title' => 'Maintenance schedules',
            'pageTitle' => 'Maintenance schedules',
            'pageSubtitle' => 'Planned service cycles and their next due dates',
            'schedules' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'machines' => (new MachineRepository($this->db))->allForFilter(),
            'plants' => (new PlantRepository($this->db))->options(),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
        ]);
    }

    public function create(): void
    {
        $machineId = (int) $this->request->query('machine_id', 0);

        $this->render('schedules/form', [
            'title' => 'New schedule',
            'pageTitle' => 'Create maintenance schedule',
            'pageSubtitle' => 'Define a recurring or one-time service plan',
            'schedule' => null,
            'selectedMachineId' => $machineId,
            'machines' => (new MachineRepository($this->db))->options(),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'defaultReminder' => (int) ($this->config['alerts']['default_reminder_days'] ?? 7),
        ]);
    }

    public function store(): void
    {
        $data = $this->formData();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->failBack($errors, $data, '/schedules/create');
        }

        try {
            $id = ScheduleService::make($this->db)->create($data, $this->userId());
        } catch (BusinessException $e) {
            $this->failBack(['schedule_name' => $e->getMessage()], $data, '/schedules/create');
        }

        $this->flash('success', 'Maintenance schedule created. Run an alert scan to generate any due alerts.');
        $this->redirect('/schedules/' . $id);
    }

    public function show(array $params): void
    {
        $repo = new ScheduleRepository($this->db);
        $schedule = $repo->find((int) $params['id']);
        if ($schedule === null) {
            $this->abort(404, 'Maintenance schedule not found.');
        }

        $this->render('schedules/show', [
            'title' => $schedule['schedule_name'],
            'pageTitle' => $schedule['schedule_name'],
            'pageSubtitle' => $schedule['machine_name'] . ' · ' . $schedule['maintenance_type'],
            'schedule' => $schedule,
            'alerts' => (new AlertRepository($this->db))->forSchedule((int) $schedule['schedule_id']),
            'workOrders' => (new WorkOrderRepository($this->db))->forSchedule((int) $schedule['schedule_id']),
        ]);
    }

    public function edit(array $params): void
    {
        $schedule = (new ScheduleRepository($this->db))->find((int) $params['id']);
        if ($schedule === null) {
            $this->abort(404, 'Maintenance schedule not found.');
        }

        $this->render('schedules/form', [
            'title' => 'Edit schedule',
            'pageTitle' => 'Edit maintenance schedule',
            'pageSubtitle' => $schedule['schedule_name'],
            'schedule' => $schedule,
            'selectedMachineId' => (int) $schedule['machine_id'],
            'machines' => (new MachineRepository($this->db))->options(true),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'defaultReminder' => (int) $schedule['reminder_days'],
        ]);
    }

    public function update(array $params): void
    {
        $repo = new ScheduleRepository($this->db);
        $schedule = $repo->find((int) $params['id']);
        if ($schedule === null) {
            $this->abort(404, 'Maintenance schedule not found.');
        }

        $data = $this->formData();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->failBack($errors, $data, '/schedules/' . $schedule['schedule_id'] . '/edit');
        }

        try {
            ScheduleService::make($this->db)->update((int) $schedule['schedule_id'], $data);
        } catch (BusinessException $e) {
            $this->failBack(['schedule_name' => $e->getMessage()], $data, '/schedules/' . $schedule['schedule_id'] . '/edit');
        }

        $this->flash('success', 'Maintenance schedule updated.');
        $this->redirect('/schedules/' . $schedule['schedule_id']);
    }

    public function pause(array $params): void
    {
        $this->changeStatus((int) $params['id'], 'pause');
    }

    public function resume(array $params): void
    {
        $this->changeStatus((int) $params['id'], 'resume');
    }

    public function cancel(array $params): void
    {
        $this->changeStatus((int) $params['id'], 'cancel');
    }

    private function changeStatus(int $id, string $action): void
    {
        $service = ScheduleService::make($this->db);
        try {
            match ($action) {
                'pause' => $service->pause($id, $this->userId()),
                'resume' => $service->resume($id, $this->userId()),
                'cancel' => $service->cancel($id, $this->userId()),
            };
            $this->flash('success', 'Schedule status updated.');
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/schedules/' . $id);
    }

    private function formData(): array
    {
        return [
            'machine_id' => (int) $this->input('machine_id', 0),
            'maintenance_type_id' => (int) $this->input('maintenance_type_id', 0),
            'schedule_name' => trim($this->string('schedule_name')),
            'description' => trim($this->string('description')),
            'frequency_value' => trim($this->string('frequency_value')),
            'frequency_unit' => strtoupper($this->string('frequency_unit')),
            'last_maintenance_date' => trim($this->string('last_maintenance_date')),
            'next_due_date' => trim($this->string('next_due_date')),
            'reminder_days' => trim($this->string('reminder_days', '7')),
        ];
    }

    private function validate(array $data): array
    {
        $validator = new Validator($data);
        $validator->required('schedule_name', 'Schedule name')->max('schedule_name', 160);
        $validator->max('description', 5000);
        $validator->required('next_due_date', 'Next due date')->date('next_due_date');
        $validator->date('last_maintenance_date');
        $validator->integer('frequency_value');
        $validator->integer('reminder_days');
        $validator->in('frequency_unit', ['', 'DAYS', 'WEEKS', 'MONTHS', 'YEARS']);

        $errors = $validator->errors();

        if ($data['frequency_value'] === '' && $data['frequency_unit'] !== '') {
            $errors['frequency_value'] = 'Enter a frequency value or clear the frequency unit.';
        }
        if ($data['frequency_value'] !== '' && $data['frequency_unit'] === '') {
            $errors['frequency_unit'] = 'Select a frequency unit.';
        }
        if ($data['frequency_value'] !== '' && (int) $data['frequency_value'] <= 0) {
            $errors['frequency_value'] = 'Frequency must be greater than zero.';
        }
        if ($data['reminder_days'] !== '' && ((int) $data['reminder_days'] < 0 || (int) $data['reminder_days'] > 365)) {
            $errors['reminder_days'] = 'Reminder days must be between 0 and 365.';
        }
        if ($data['last_maintenance_date'] !== '' && $data['next_due_date'] !== '' && $data['last_maintenance_date'] > $data['next_due_date']) {
            $errors['next_due_date'] = 'The next due date cannot be before the last maintenance date.';
        }
        if ((new MachineRepository($this->db))->find((int) $data['machine_id']) === null) {
            $errors['machine_id'] = 'Select a valid machine.';
        }
        if ((new MaintenanceTypeRepository($this->db))->find((int) $data['maintenance_type_id']) === null) {
            $errors['maintenance_type_id'] = 'Select a valid maintenance type.';
        }

        return $errors;
    }
}
