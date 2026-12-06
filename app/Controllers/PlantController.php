<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Repositories\PlantRepository;
use PDOException;

final class PlantController extends BaseController
{
    public function index(): void
    {
        $repo = new PlantRepository($this->db);
        $search = trim((string) $this->request->query('search', ''));
        $result = $repo->paginate($search, $this->page(), $this->perPage());

        $this->render('plants/index', [
            'title' => 'Plants',
            'pageTitle' => 'Plant management',
            'pageSubtitle' => 'Locations, contacts and machine distribution',
            'plants' => $result['items'],
            'pagination' => $result,
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('plants/form', [
            'title' => 'New plant',
            'pageTitle' => 'Add plant',
            'pageSubtitle' => 'Create a plant or industrial site',
            'plant' => null,
        ]);
    }

    public function store(): void
    {
        $data = [
            'plant_name' => trim($this->string('plant_name')),
            'location' => trim($this->string('location')),
            'contact_no' => trim($this->string('contact_no')),
        ];

        $validator = new Validator($data);
        $validator->required('plant_name', 'Plant name')->max('plant_name', 120);
        $validator->required('location', 'Location')->max('location', 255);
        $validator->max('contact_no', 30);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/plants/create');
        }

        try {
            (new PlantRepository($this->db))->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['plant_name' => 'A plant with this name and location already exists.'], $data, '/plants/create');
            }
            throw $e;
        }

        $this->flash('success', 'Plant created successfully.');
        $this->redirect('/plants');
    }

    public function edit(array $params): void
    {
        $plant = (new PlantRepository($this->db))->find((int) $params['id']);
        if ($plant === null) {
            $this->abort(404, 'Plant not found.');
        }

        $this->render('plants/form', [
            'title' => 'Edit plant',
            'pageTitle' => 'Edit plant',
            'pageSubtitle' => $plant['plant_name'],
            'plant' => $plant,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new PlantRepository($this->db);
        $plant = $repo->find((int) $params['id']);
        if ($plant === null) {
            $this->abort(404, 'Plant not found.');
        }

        $data = [
            'plant_name' => trim($this->string('plant_name')),
            'location' => trim($this->string('location')),
            'contact_no' => trim($this->string('contact_no')),
        ];

        $validator = new Validator($data);
        $validator->required('plant_name', 'Plant name')->max('plant_name', 120);
        $validator->required('location', 'Location')->max('location', 255);
        $validator->max('contact_no', 30);

        if ($validator->fails()) {
            $this->failBack($validator->errors(), $data, '/plants/' . $plant['plant_id'] . '/edit');
        }

        try {
            $repo->update((int) $plant['plant_id'], $data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['plant_name' => 'Another plant already uses this name and location.'], $data, '/plants/' . $plant['plant_id'] . '/edit');
            }
            throw $e;
        }

        $this->flash('success', 'Plant updated.');
        $this->redirect('/plants');
    }

    public function destroy(array $params): void
    {
        $repo = new PlantRepository($this->db);
        $plant = $repo->find((int) $params['id']);
        if ($plant === null) {
            $this->abort(404, 'Plant not found.');
        }

        if ($repo->machineCount((int) $plant['plant_id']) > 0) {
            $this->flash('danger', 'This plant still has machines. Move or retire those machines first.');
            $this->redirect('/plants');
        }

        try {
            $repo->delete((int) $plant['plant_id']);
            $this->flash('success', 'Plant deleted.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('danger', 'This plant is referenced by other records and cannot be deleted.');
            } else {
                throw $e;
            }
        }

        $this->redirect('/plants');
    }
}
