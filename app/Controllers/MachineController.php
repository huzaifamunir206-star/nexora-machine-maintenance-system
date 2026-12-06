<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Repositories\ActivityRepository;
use App\Repositories\AlertRepository;
use App\Repositories\MachineRepository;
use App\Repositories\MachineTypeRepository;
use App\Repositories\PlantRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\WorkOrderRepository;
use PDOException;

final class MachineController extends BaseController
{
    private const STATUSES = ['OPERATIONAL', 'MAINTENANCE', 'OUT_OF_SERVICE', 'RETIRED'];

    public function index(): void
    {
        $repo = new MachineRepository($this->db);
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'plant_id' => $this->request->query('plant_id', ''),
            'machine_type_id' => $this->request->query('machine_type_id', ''),
            'status' => (string) $this->request->query('status', ''),
        ];
        $result = $repo->paginate($filters, $this->page(), $this->perPage());

        $this->render('machines/index', [
            'title' => 'Machines',
            'pageTitle' => 'Machine management',
            'pageSubtitle' => 'Installed assets, status and maintenance exposure',
            'machines' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'plants' => (new PlantRepository($this->db))->options(),
            'types' => (new MachineTypeRepository($this->db))->options(),
        ]);
    }

    public function create(): void
    {
        $this->render('machines/form', [
            'title' => 'New machine',
            'pageTitle' => 'Add machine',
            'pageSubtitle' => 'Register an industrial asset',
            'machine' => null,
            'plants' => (new PlantRepository($this->db))->options(),
            'types' => (new MachineTypeRepository($this->db))->options(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(): void
    {
        $data = $this->formData();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->failBack($errors, $data, '/machines/create');
        }

        try {
            $machineId = (new MachineRepository($this->db))->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['serial_no' => 'This serial number is already registered.'], $data, '/machines/create');
            }
            throw $e;
        }

        $this->flash('success', 'Machine registered successfully.');
        $this->redirect('/machines/' . $machineId);
    }

    public function show(array $params): void
    {
        $machines = new MachineRepository($this->db);
        $machine = $machines->find((int) $params['id']);
        if ($machine === null) {
            $this->abort(404, 'Machine not found.');
        }

        $this->render('machines/show', [
            'title' => $machine['machine_name'],
            'pageTitle' => $machine['machine_name'],
            'pageSubtitle' => $machine['serial_no'] . ' · ' . $machine['plant_name'],
            'machine' => $machine,
            'schedules' => (new ScheduleRepository($this->db))->forMachine((int) $machine['machine_id']),
            'workOrders' => (new WorkOrderRepository($this->db))->forMachine((int) $machine['machine_id'], 8),
            'alerts' => (new AlertRepository($this->db))->forMachine((int) $machine['machine_id'], 8),
            'activities' => (new ActivityRepository($this->db))->forMachine((int) $machine['machine_id'], 8),
        ]);
    }

    public function edit(array $params): void
    {
        $machine = (new MachineRepository($this->db))->find((int) $params['id']);
        if ($machine === null) {
            $this->abort(404, 'Machine not found.');
        }

        $this->render('machines/form', [
            'title' => 'Edit machine',
            'pageTitle' => 'Edit machine',
            'pageSubtitle' => $machine['serial_no'],
            'machine' => $machine,
            'plants' => (new PlantRepository($this->db))->options(),
            'types' => (new MachineTypeRepository($this->db))->options(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new MachineRepository($this->db);
        $machine = $repo->find((int) $params['id']);
        if ($machine === null) {
            $this->abort(404, 'Machine not found.');
        }

        $data = $this->formData();
        $errors = $this->validate($data, (int) $machine['machine_id']);

        if ($data['machine_status'] === 'RETIRED' && $machine['machine_status'] !== 'RETIRED') {
            if ($repo->activeWorkOrderCount((int) $machine['machine_id']) > 0) {
                $errors['machine_status'] = 'Complete or cancel active work orders before retiring this machine.';
            }
            if ((new ScheduleRepository($this->db))->countActiveForMachine((int) $machine['machine_id']) > 0) {
                $errors['machine_status'] = 'Pause or cancel active maintenance schedules before retiring this machine.';
            }
        }

        if ($errors !== []) {
            $this->failBack($errors, $data, '/machines/' . $machine['machine_id'] . '/edit');
        }

        try {
            $repo->update((int) $machine['machine_id'], $data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['serial_no' => 'Another machine already uses this serial number.'], $data, '/machines/' . $machine['machine_id'] . '/edit');
            }
            throw $e;
        }

        $this->flash('success', 'Machine updated.');
        $this->redirect('/machines/' . $machine['machine_id']);
    }

    public function destroy(array $params): void
    {
        $repo = new MachineRepository($this->db);
        $machine = $repo->find((int) $params['id']);
        if ($machine === null) {
            $this->abort(404, 'Machine not found.');
        }

        if ($repo->hasReferences((int) $machine['machine_id'])) {
            $this->flash('danger', 'This machine has maintenance history and cannot be deleted. Set its status to Retired instead.');
            $this->redirect('/machines/' . $machine['machine_id']);
        }

        try {
            $repo->delete((int) $machine['machine_id']);
            $this->flash('success', 'Machine deleted.');
            $this->redirect('/machines');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('danger', 'This machine is referenced by other records and cannot be deleted.');
                $this->redirect('/machines/' . $machine['machine_id']);
            }
            throw $e;
        }
    }

    private function formData(): array
    {
        return [
            'plant_id' => (int) $this->input('plant_id', 0),
            'machine_type_id' => (int) $this->input('machine_type_id', 0),
            'machine_name' => trim($this->string('machine_name')),
            'serial_no' => trim($this->string('serial_no')),
            'installation_date' => trim($this->string('installation_date')),
            'machine_status' => strtoupper($this->string('machine_status', 'OPERATIONAL')),
            'notes' => trim($this->string('notes')),
        ];
    }

    private function validate(array $data, ?int $excludeMachineId = null): array
    {
        $validator = new Validator($data);
        $validator->required('machine_name', 'Machine name')->max('machine_name', 120);
        $validator->required('serial_no', 'Serial number')->max('serial_no', 100);
        $validator->date('installation_date');
        $validator->in('machine_status', self::STATUSES);
        $validator->max('notes', 5000);

        $errors = $validator->errors();

        if ((new PlantRepository($this->db))->find((int) $data['plant_id']) === null) {
            $errors['plant_id'] = 'Select a valid plant.';
        }
        if ((new MachineTypeRepository($this->db))->find((int) $data['machine_type_id']) === null) {
            $errors['machine_type_id'] = 'Select a valid machine type.';
        }
        if ($data['serial_no'] !== '' && (new MachineRepository($this->db))->serialExists($data['serial_no'], $excludeMachineId)) {
            $errors['serial_no'] = 'This serial number is already registered.';
        }

        return $errors;
    }
}
