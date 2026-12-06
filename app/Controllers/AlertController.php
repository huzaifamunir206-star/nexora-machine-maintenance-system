<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Validator;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\PlantRepository;
use App\Repositories\ScheduleRepository;
use App\Services\AlertService;

final class AlertController extends BaseController
{
    private const PRIORITIES = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];

    public function index(): void
    {
        $repo = new AlertRepository($this->db);
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'status' => (string) $this->request->query('status', 'OPEN_ALL'),
            'priority' => (string) $this->request->query('priority', ''),
            'type' => (string) $this->request->query('type', ''),
            'machine_id' => $this->request->query('machine_id', ''),
            'plant_id' => $this->request->query('plant_id', ''),
            'date_from' => (string) $this->request->query('date_from', ''),
            'date_to' => (string) $this->request->query('date_to', ''),
        ];
        if ($filters['status'] === 'ALL') {
            $filters['status'] = '';
        }
        $result = $repo->paginate($filters, $this->page(), $this->perPage());

        $this->render('alerts/index', [
            'title' => 'Alerts',
            'pageTitle' => 'Alert center',
            'pageSubtitle' => 'Automated and manual maintenance alerts',
            'alerts' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'machines' => (new MachineRepository($this->db))->allForFilter(),
            'plants' => (new PlantRepository($this->db))->options(),
            'stats' => [
                'open' => $repo->countOpen(),
                'unacknowledged' => $repo->countUnacknowledged(),
                'critical' => $repo->countOpenByPriority('CRITICAL'),
                'high' => $repo->countOpenByPriority('HIGH'),
            ],
        ]);
    }

    public function show(array $params): void
    {
        $repo = new AlertRepository($this->db);
        $alert = $repo->find((int) $params['id']);
        if ($alert === null) {
            $this->abort(404, 'Alert not found.');
        }

        $role = $this->role();
        $isLinkedTech = $role === 'TECHNICIAN'
            && (int) ($alert['assigned_user_id'] ?? 0) === $this->userId();
        $active = in_array($alert['alert_status'], ['OPEN', 'ACKNOWLEDGED'], true);
        $hasNoWorkOrder = empty($alert['linked_work_order_id']);

        $this->render('alerts/show', [
            'title' => $alert['title'],
            'pageTitle' => $alert['title'],
            'pageSubtitle' => record_no('ALR', (int) $alert['alert_id']) . ' · ' . $alert['machine_name'],
            'alert' => $alert,
            'canAcknowledge' => $active && (has_role('ADMIN', 'MANAGER') || $isLinkedTech),
            'canDismiss' => has_role('ADMIN', 'MANAGER') && !in_array($alert['alert_status'], ['RESOLVED', 'DISMISSED'], true),
            'canCreateWorkOrder' => has_role('ADMIN', 'MANAGER') && $hasNoWorkOrder && !in_array($alert['alert_status'], ['RESOLVED', 'DISMISSED'], true),
        ]);
    }

    public function create(): void
    {
        $machines = (new MachineRepository($this->db))->options();
        $schedules = (new ScheduleRepository($this->db))->options();

        $this->render('alerts/form', [
            'title' => 'Manual alert',
            'pageTitle' => 'Raise manual alert',
            'pageSubtitle' => 'Create a maintenance alert outside the automatic schedule',
            'machines' => $machines,
            'schedules' => $schedules,
            'selectedMachineId' => (int) $this->request->query('machine_id', 0),
            'selectedScheduleId' => (int) $this->request->query('schedule_id', 0),
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function store(): void
    {
        $data = [
            'machine_id' => (int) $this->input('machine_id', 0),
            'schedule_id' => (int) $this->input('schedule_id', 0),
            'title' => trim($this->string('title')),
            'description' => trim($this->string('description')),
            'priority' => strtoupper($this->string('priority', 'MEDIUM')),
            'due_date' => trim($this->string('due_date')),
        ];

        $validator = new Validator($data);
        $validator->required('title', 'Alert title')->max('title', 180);
        $validator->required('description', 'Description')->min('description', 5);
        $validator->in('priority', self::PRIORITIES);
        $validator->date('due_date');

        $errors = $validator->errors();
        if ((new MachineRepository($this->db))->find((int) $data['machine_id']) === null) {
            $errors['machine_id'] = 'Select a valid machine.';
        }
        if ($data['schedule_id'] > 0) {
            $schedule = (new ScheduleRepository($this->db))->find($data['schedule_id']);
            if ($schedule === null || (int) $schedule['machine_id'] !== $data['machine_id']) {
                $errors['schedule_id'] = 'The selected schedule does not belong to the selected machine.';
            }
        }

        if ($errors !== []) {
            $this->failBack($errors, $data, '/alerts/create');
        }

        try {
            $alertId = AlertService::make($this->db)->createManual([
                'machine_id' => $data['machine_id'],
                'schedule_id' => $data['schedule_id'] > 0 ? $data['schedule_id'] : null,
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'due_date' => $data['due_date'] ?: null,
            ], $this->userId());
        } catch (BusinessException $e) {
            $this->failBack(['title' => $e->getMessage()], $data, '/alerts/create');
        }

        $this->flash('success', 'Manual alert created and managers notified.');
        $this->redirect('/alerts/' . $alertId);
    }

    public function acknowledge(array $params): void
    {
        try {
            AlertService::make($this->db)->acknowledge((int) $params['id'], $this->userId(), $this->role());
            $this->flash('success', 'Alert acknowledged.');
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/alerts/' . (int) $params['id']);
    }

    public function dismiss(array $params): void
    {
        try {
            AlertService::make($this->db)->dismiss((int) $params['id'], $this->userId());
            $this->flash('success', 'Alert dismissed.');
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/alerts/' . (int) $params['id']);
    }

    public function scan(): void
    {
        $summary = AlertService::make($this->db)->generateAutomatic(false, false);
        $message = sprintf(
            'Alert scan complete: %d created, %d escalated, %d skipped, %d error(s).',
            $summary['created'],
            $summary['escalated'],
            $summary['skipped'],
            $summary['errors']
        );
        $this->flash($summary['errors'] > 0 ? 'warning' : 'success', $message);
        $this->redirect('/alerts');
    }
}
