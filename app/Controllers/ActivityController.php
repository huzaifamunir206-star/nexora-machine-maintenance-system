<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ActivityRepository;
use App\Repositories\MachineRepository;
use App\Repositories\PlantRepository;
use App\Repositories\UserRepository;

final class ActivityController extends BaseController
{
    public function index(): void
    {
        $repo = new ActivityRepository($this->db);
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'type' => (string) $this->request->query('type', ''),
            'technician_id' => $this->request->query('technician_id', ''),
            'machine_id' => $this->request->query('machine_id', ''),
            'plant_id' => $this->request->query('plant_id', ''),
            'date_from' => (string) $this->request->query('date_from', ''),
            'date_to' => (string) $this->request->query('date_to', ''),
        ];
        $result = $repo->paginate($filters, $this->page(), $this->perPage());

        $this->render('activities/index', [
            'title' => 'Maintenance history',
            'pageTitle' => 'Maintenance history',
            'pageSubtitle' => 'Append-only activity log across every work order',
            'activities' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'machines' => (new MachineRepository($this->db))->allForFilter(),
            'plants' => (new PlantRepository($this->db))->options(),
            'users' => (new UserRepository($this->db))->technicians(false),
        ]);
    }
}
