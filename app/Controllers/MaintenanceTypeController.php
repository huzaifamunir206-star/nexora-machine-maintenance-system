<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Repositories\MaintenanceTypeRepository;
use PDOException;

final class MaintenanceTypeController extends BaseController
{
    public function index(): void
    {
        $repo = new MaintenanceTypeRepository($this->db);
        $search = trim((string) $this->request->query('search', ''));
        $result = $repo->paginate($search, $this->page(), $this->perPage());

        $this->render('maintenance-types/index', [
            'title' => 'Maintenance types',
            'pageTitle' => 'Maintenance types',
            'pageSubtitle' => 'Service categories used by schedules and work orders',
            'types' => $result['items'],
            'pagination' => $result,
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('maintenance-types/form', [
            'title' => 'New maintenance type',
            'pageTitle' => 'Add maintenance type',
            'pageSubtitle' => 'Define a maintenance category',
            'type' => null,
        ]);
    }

    public function store(): void
    {
        $data = [
            'type_name' => trim($this->string('type_name')),
            'description' => trim($this->string('description')),
        ];

        $validator = new Validator($data);
        $validator->required('type_name', 'Type name')->max('type_name', 100);
        $validator->max('description', 5000);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/maintenance-types/create');
        }

        try {
            (new MaintenanceTypeRepository($this->db))->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['type_name' => 'A maintenance type with this name already exists.'], $data, '/maintenance-types/create');
            }
            throw $e;
        }

        $this->flash('success', 'Maintenance type created.');
        $this->redirect('/maintenance-types');
    }

    public function edit(array $params): void
    {
        $type = (new MaintenanceTypeRepository($this->db))->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Maintenance type not found.');
        }

        $this->render('maintenance-types/form', [
            'title' => 'Edit maintenance type',
            'pageTitle' => 'Edit maintenance type',
            'pageSubtitle' => $type['type_name'],
            'type' => $type,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new MaintenanceTypeRepository($this->db);
        $type = $repo->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Maintenance type not found.');
        }

        $data = [
            'type_name' => trim($this->string('type_name')),
            'description' => trim($this->string('description')),
        ];

        $validator = new Validator($data);
        $validator->required('type_name', 'Type name')->max('type_name', 100);
        $validator->max('description', 5000);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/maintenance-types/' . $type['maintenance_type_id'] . '/edit');
        }

        try {
            $repo->update((int) $type['maintenance_type_id'], $data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['type_name' => 'Another maintenance type already uses this name.'], $data, '/maintenance-types/' . $type['maintenance_type_id'] . '/edit');
            }
            throw $e;
        }

        $this->flash('success', 'Maintenance type updated.');
        $this->redirect('/maintenance-types');
    }

    public function destroy(array $params): void
    {
        $repo = new MaintenanceTypeRepository($this->db);
        $type = $repo->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Maintenance type not found.');
        }

        if ($repo->referenceCount((int) $type['maintenance_type_id']) > 0) {
            $this->flash('danger', 'This maintenance type is used by existing schedules or work orders.');
            $this->redirect('/maintenance-types');
        }

        try {
            $repo->delete((int) $type['maintenance_type_id']);
            $this->flash('success', 'Maintenance type deleted.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('danger', 'This maintenance type is referenced by other records.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/maintenance-types');
    }
}
