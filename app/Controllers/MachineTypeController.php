<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Repositories\MachineTypeRepository;
use PDOException;

final class MachineTypeController extends BaseController
{
    public function index(): void
    {
        $repo = new MachineTypeRepository($this->db);
        $search = trim((string) $this->request->query('search', ''));
        $result = $repo->paginate($search, $this->page(), $this->perPage());

        $this->render('machine-types/index', [
            'title' => 'Machine types',
            'pageTitle' => 'Machine types',
            'pageSubtitle' => 'Asset classification and fleet distribution',
            'types' => $result['items'],
            'pagination' => $result,
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('machine-types/form', [
            'title' => 'New machine type',
            'pageTitle' => 'Add machine type',
            'pageSubtitle' => 'Create a reusable equipment classification',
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
            $this->failBack($validator->errors(), $data, '/machine-types/create');
        }

        try {
            (new MachineTypeRepository($this->db))->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['type_name' => 'A machine type with this name already exists.'], $data, '/machine-types/create');
            }
            throw $e;
        }

        $this->flash('success', 'Machine type created.');
        $this->redirect('/machine-types');
    }

    public function edit(array $params): void
    {
        $type = (new MachineTypeRepository($this->db))->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Machine type not found.');
        }

        $this->render('machine-types/form', [
            'title' => 'Edit machine type',
            'pageTitle' => 'Edit machine type',
            'pageSubtitle' => $type['type_name'],
            'type' => $type,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new MachineTypeRepository($this->db);
        $type = $repo->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Machine type not found.');
        }

        $data = [
            'type_name' => trim($this->string('type_name')),
            'description' => trim($this->string('description')),
        ];

        $validator = new Validator($data);
        $validator->required('type_name', 'Type name')->max('type_name', 100);
        $validator->max('description', 5000);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/machine-types/' . $type['machine_type_id'] . '/edit');
        }

        try {
            $repo->update((int) $type['machine_type_id'], $data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['type_name' => 'Another machine type already uses this name.'], $data, '/machine-types/' . $type['machine_type_id'] . '/edit');
            }
            throw $e;
        }

        $this->flash('success', 'Machine type updated.');
        $this->redirect('/machine-types');
    }

    public function destroy(array $params): void
    {
        $repo = new MachineTypeRepository($this->db);
        $type = $repo->find((int) $params['id']);
        if ($type === null) {
            $this->abort(404, 'Machine type not found.');
        }

        if ($repo->machineCount((int) $type['machine_type_id']) > 0) {
            $this->flash('danger', 'This machine type is still used by one or more machines.');
            $this->redirect('/machine-types');
        }

        try {
            $repo->delete((int) $type['machine_type_id']);
            $this->flash('success', 'Machine type deleted.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('danger', 'This machine type is referenced by other records.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/machine-types');
    }
}
