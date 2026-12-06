<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BusinessException;
use App\Core\Validator;
use App\Repositories\ActivityRepository;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\MaintenanceTypeRepository;
use App\Repositories\PlantRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkOrderRepository;
use App\Services\WorkOrderService;

final class WorkOrderController extends BaseController
{
    private const PRIORITIES = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];
    private const ACTIVITY_TYPES = ['NOTE', 'INSPECTION', 'REPAIR', 'PART_REPLACEMENT'];

    public function index(): void
    {
        $repo = new WorkOrderRepository($this->db);
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'status' => (string) $this->request->query('status', 'ACTIVE_ALL'),
            'priority' => (string) $this->request->query('priority', ''),
            'technician_id' => $this->request->query('technician_id', ''),
            'machine_id' => $this->request->query('machine_id', ''),
            'plant_id' => $this->request->query('plant_id', ''),
            'maintenance_type_id' => $this->request->query('maintenance_type_id', ''),
            'date_from' => (string) $this->request->query('date_from', ''),
            'date_to' => (string) $this->request->query('date_to', ''),
        ];
        if ($filters['status'] === 'ALL') {
            $filters['status'] = '';
        }
        if ($this->role() === 'TECHNICIAN') {
            $filters['technician_id'] = $this->userId();
        }
        $result = $repo->paginate($filters, $this->page(), $this->perPage());

        $this->render('work-orders/index', [
            'title' => 'Work orders',
            'pageTitle' => 'Work orders',
            'pageSubtitle' => $this->role() === 'TECHNICIAN' ? 'Assignments and maintenance execution' : 'Assignment, execution and completion control',
            'workOrders' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'machines' => (new MachineRepository($this->db))->allForFilter(),
            'plants' => (new PlantRepository($this->db))->options(),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'technicians' => (new UserRepository($this->db))->technicians(),
            'stats' => [
                'active' => $repo->countActive(),
                'in_progress' => $repo->countInProgress(),
                'unassigned' => $repo->countUnassigned(),
                'overdue' => $repo->countOverdueScheduled(),
            ],
        ]);
    }

    public function create(): void
    {
        $alert = null;
        $schedule = null;
        $alertId = (int) $this->request->query('alert_id', 0);
        $scheduleId = (int) $this->request->query('schedule_id', 0);

        if ($alertId > 0) {
            $alert = (new AlertRepository($this->db))->find($alertId);
            if ($alert === null) {
                $this->abort(404, 'Alert not found.');
            }
            if (in_array($alert['alert_status'], ['RESOLVED', 'DISMISSED'], true)) {
                $this->flash('danger', 'A closed alert cannot be converted into a work order.');
                $this->redirect('/alerts/' . $alertId);
            }
            if (!empty($alert['linked_work_order_id'])) {
                $this->flash('warning', 'This alert already has a work order.');
                $this->redirect('/work-orders/' . $alert['linked_work_order_id']);
            }
            if ($alert['schedule_id'] !== null) {
                $scheduleId = (int) $alert['schedule_id'];
            }
        }

        if ($scheduleId > 0) {
            $schedule = (new ScheduleRepository($this->db))->find($scheduleId);
            if ($schedule === null) {
                $this->abort(404, 'Maintenance schedule not found.');
            }
            if ($alert !== null && (int) $schedule['machine_id'] !== (int) $alert['machine_id']) {
                $this->abort(400, 'The alert and schedule do not belong to the same machine.');
            }
        }

        $prefill = [
            'alert_id' => $alert['alert_id'] ?? '',
            'schedule_id' => $schedule['schedule_id'] ?? '',
            'machine_id' => $alert['machine_id'] ?? $schedule['machine_id'] ?? $this->request->query('machine_id', ''),
            'maintenance_type_id' => $schedule['maintenance_type_id'] ?? '',
            'assigned_user_id' => '',
            'title' => $alert['title'] ?? ($schedule ? 'Maintenance — ' . $schedule['machine_name'] : ''),
            'work_description' => $alert['description'] ?? ($schedule['description'] ?? ''),
            'priority' => $alert['priority'] ?? 'MEDIUM',
            'scheduled_start' => '',
        ];

        $this->render('work-orders/form', [
            'title' => 'New work order',
            'pageTitle' => 'Create work order',
            'pageSubtitle' => $alert ? 'From alert ' . record_no('ALR', (int) $alert['alert_id']) : ($schedule ? 'From schedule ' . $schedule['schedule_name'] : 'Direct maintenance assignment'),
            'workOrder' => null,
            'alert' => $alert,
            'schedule' => $schedule,
            'prefill' => $prefill,
            'machines' => (new MachineRepository($this->db))->options(),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'technicians' => (new UserRepository($this->db))->technicians(),
            'priorities' => self::PRIORITIES,
            'lockContext' => $alert !== null || $schedule !== null,
        ]);
    }

    public function store(): void
    {
        $data = [
            'machine_id' => (int) $this->input('machine_id', 0),
            'maintenance_type_id' => (int) $this->input('maintenance_type_id', 0),
            'schedule_id' => (int) $this->input('schedule_id', 0),
            'alert_id' => (int) $this->input('alert_id', 0),
            'assigned_user_id' => (int) $this->input('assigned_user_id', 0),
            'title' => trim($this->string('title')),
            'work_description' => trim($this->string('work_description')),
            'priority' => strtoupper($this->string('priority', 'MEDIUM')),
            'scheduled_start' => trim($this->string('scheduled_start')),
        ];

        $validator = new Validator($data);
        $validator->required('title', 'Work order title')->max('title', 180);
        $validator->max('work_description', 5000);
        $validator->in('priority', self::PRIORITIES);
        $validator->datetime('scheduled_start');
        $validator->required('machine_id', 'Machine');

        $redirect = $data['alert_id'] > 0
            ? '/work-orders/create?alert_id=' . $data['alert_id']
            : ($data['schedule_id'] > 0 ? '/work-orders/create?schedule_id=' . $data['schedule_id'] : '/work-orders/create');

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, $redirect);
        }

        try {
            $id = WorkOrderService::make($this->db)->create($data, $this->userId());
        } catch (BusinessException $e) {
            $this->failBack(['title' => $e->getMessage()], $data, $redirect);
        }

        $this->flash('success', 'Work order created.');
        $this->redirect('/work-orders/' . $id);
    }

    public function show(array $params): void
    {
        $repo = new WorkOrderRepository($this->db);
        $workOrder = $repo->find((int) $params['id']);
        if ($workOrder === null) {
            $this->abort(404, 'Work order not found.');
        }

        if ($this->role() === 'TECHNICIAN' && (int) $workOrder['assigned_user_id'] !== $this->userId()) {
            $this->abort(403, 'You can only view work orders assigned to you.');
        }

        $isClosed = in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true);
        $isAssignedToMe = (int) $workOrder['assigned_user_id'] === $this->userId();
        $canOperate = !$isClosed && (has_role('ADMIN', 'MANAGER') || (has_role('TECHNICIAN') && $isAssignedToMe));

        $this->render('work-orders/show', [
            'title' => $workOrder['title'],
            'pageTitle' => $workOrder['title'],
            'pageSubtitle' => record_no('WO', (int) $workOrder['work_order_id']) . ' · ' . $workOrder['machine_name'],
            'workOrder' => $workOrder,
            'activities' => (new ActivityRepository($this->db))->forWorkOrder((int) $workOrder['work_order_id']),
            'canEdit' => has_role('ADMIN', 'MANAGER') && !$isClosed,
            'canOperate' => $canOperate,
            'canStart' => $canOperate && $workOrder['work_status'] === 'ASSIGNED',
            'canHold' => $canOperate && $workOrder['work_status'] === 'IN_PROGRESS',
            'canResume' => $canOperate && $workOrder['work_status'] === 'ON_HOLD',
            'canComplete' => $canOperate && in_array($workOrder['work_status'], ['IN_PROGRESS', 'ON_HOLD'], true),
            'canCancel' => has_role('ADMIN', 'MANAGER') && !$isClosed,
            'activityTypes' => self::ACTIVITY_TYPES,
        ]);
    }

    public function edit(array $params): void
    {
        $workOrder = (new WorkOrderRepository($this->db))->find((int) $params['id']);
        if ($workOrder === null) {
            $this->abort(404, 'Work order not found.');
        }
        if (in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true)) {
            $this->flash('danger', 'Closed work orders cannot be edited.');
            $this->redirect('/work-orders/' . $workOrder['work_order_id']);
        }

        $this->render('work-orders/form', [
            'title' => 'Edit work order',
            'pageTitle' => 'Edit work order',
            'pageSubtitle' => record_no('WO', (int) $workOrder['work_order_id']),
            'workOrder' => $workOrder,
            'alert' => null,
            'schedule' => null,
            'prefill' => [
                'alert_id' => '',
                'schedule_id' => $workOrder['schedule_id'] ?? '',
                'machine_id' => $workOrder['machine_id'],
                'maintenance_type_id' => $workOrder['maintenance_type_id'],
                'assigned_user_id' => $workOrder['assigned_user_id'] ?? '',
                'title' => $workOrder['title'],
                'work_description' => $workOrder['work_description'] ?? '',
                'priority' => $workOrder['priority'],
                'scheduled_start' => datetime_input($workOrder['scheduled_start']),
            ],
            'machines' => (new MachineRepository($this->db))->options(true),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'technicians' => (new UserRepository($this->db))->technicians(),
            'priorities' => self::PRIORITIES,
            'lockContext' => true,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new WorkOrderRepository($this->db);
        $workOrder = $repo->find((int) $params['id']);
        if ($workOrder === null) {
            $this->abort(404, 'Work order not found.');
        }

        $data = [
            'title' => trim($this->string('title')),
            'work_description' => trim($this->string('work_description')),
            'priority' => strtoupper($this->string('priority', 'MEDIUM')),
            'scheduled_start' => trim($this->string('scheduled_start')),
            'assigned_user_id' => (int) $this->input('assigned_user_id', 0),
        ];

        $validator = new Validator($data);
        $validator->required('title', 'Work order title')->max('title', 180);
        $validator->in('priority', self::PRIORITIES);
        $validator->datetime('scheduled_start');
        $validator->max('work_description', 5000);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/work-orders/' . $workOrder['work_order_id'] . '/edit');
        }

        try {
            WorkOrderService::make($this->db)->update((int) $workOrder['work_order_id'], $data, $this->userId(), $this->role());
        } catch (BusinessException $e) {
            $this->failBack(['title' => $e->getMessage()], $data, '/work-orders/' . $workOrder['work_order_id'] . '/edit');
        }

        $this->flash('success', 'Work order updated.');
        $this->redirect('/work-orders/' . $workOrder['work_order_id']);
    }

    public function start(array $params): void
    {
        $this->runAction((int) $params['id'], 'start');
    }

    public function hold(array $params): void
    {
        $this->runAction((int) $params['id'], 'hold');
    }

    public function resume(array $params): void
    {
        $this->runAction((int) $params['id'], 'resume');
    }

    public function complete(array $params): void
    {
        $id = (int) $params['id'];
        $notes = trim($this->string('completion_notes'));
        $minutes = (int) $this->input('time_spent_minutes', 0);

        if (mb_strlen($notes) < 5) {
            $this->flash('danger', 'Completion notes must be at least 5 characters.');
            $this->redirect('/work-orders/' . $id);
        }
        if ($minutes < 0 || $minutes > 1440) {
            $this->flash('danger', 'Time spent must be between 0 and 1440 minutes.');
            $this->redirect('/work-orders/' . $id);
        }

        try {
            $result = WorkOrderService::make($this->db)->complete($id, [
                'completion_notes' => $notes,
                'time_spent_minutes' => $minutes,
            ], $this->userId(), $this->role());

            $message = $result['schedule_completed']
                ? 'Work order completed. The maintenance schedule is now completed.'
                : ($result['next_due'] ? 'Work order completed. Next maintenance due ' . format_date($result['next_due']) . '.' : 'Work order completed.');
            $this->flash('success', $message);
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }

        $this->redirect('/work-orders/' . $id);
    }

    public function cancel(array $params): void
    {
        $this->runAction((int) $params['id'], 'cancel');
    }

    public function addActivity(array $params): void
    {
        $id = (int) $params['id'];
        $data = [
            'activity_type' => strtoupper($this->string('activity_type', 'NOTE')),
            'activity_description' => trim($this->string('activity_description')),
            'time_spent_minutes' => (int) $this->input('time_spent_minutes', 0),
        ];
        $validator = new Validator($data);
        $validator->in('activity_type', self::ACTIVITY_TYPES);
        $validator->required('activity_description', 'Description');
        $validator->integer('time_spent_minutes');
        $validator->minValue('time_spent_minutes', 0);
        $validator->maxValue('time_spent_minutes', 1440);

        if ($validator->fails()) {
            $this->flash('danger', $validator->first() ?? 'Invalid activity.');
            $this->redirect('/work-orders/' . $id);
        }

        try {
            WorkOrderService::make($this->db)->addActivity($id, $data, $this->userId(), $this->role());
            $this->flash('success', 'Maintenance activity recorded.');
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }

        $this->redirect('/work-orders/' . $id);
    }

    private function runAction(int $id, string $action): void
    {
        try {
            $service = WorkOrderService::make($this->db);
            match ($action) {
                'start' => $service->start($id, $this->userId(), $this->role()),
                'hold' => $service->hold($id, $this->userId(), $this->role()),
                'resume' => $service->resume($id, $this->userId(), $this->role()),
                'cancel' => $service->cancel($id, $this->userId(), $this->role()),
            };
            $this->flash('success', match ($action) {
                'start' => 'Work order started.',
                'hold' => 'Work order placed on hold.',
                'resume' => 'Work order resumed.',
                'cancel' => 'Work order cancelled and the linked alert reopened.',
            });
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/work-orders/' . $id);
    }
}
