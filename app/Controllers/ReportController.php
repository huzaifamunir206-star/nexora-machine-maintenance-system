<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Repositories\MachineRepository;
use App\Repositories\MaintenanceTypeRepository;
use App\Repositories\PlantRepository;
use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;

final class ReportController extends BaseController
{
    public function index(): void
    {
        $filters = $this->filters();
        $repo = new ReportRepository($this->db);

        $summary = $repo->summary($filters);
        $workOrders = $repo->workOrders($filters, 25);
        $statusBreakdown = $repo->statusBreakdown($filters);
        $priorityBreakdown = $repo->priorityBreakdown($filters);
        $typeBreakdown = $repo->maintenanceTypeBreakdown($filters);
        $monthly = $this->monthlySeries($repo->monthlyCompletions($filters), $filters['date_from'], $filters['date_to']);

        $this->render('reports/index', [
            'title' => 'Maintenance reports',
            'pageTitle' => 'Maintenance reports',
            'pageSubtitle' => 'Operational performance, workload and maintenance history',
            'filters' => $filters,
            'summary' => $summary,
            'workOrders' => $workOrders,
            'overdueSchedules' => $repo->overdueSchedules($filters),
            'technicianWorkload' => $repo->technicianWorkload($filters),
            'machineSummary' => $repo->machineSummary($filters),
            'plants' => (new PlantRepository($this->db))->options(),
            'machines' => (new MachineRepository($this->db))->allForFilter(),
            'types' => (new MaintenanceTypeRepository($this->db))->options(),
            'technicians' => (new UserRepository($this->db))->technicians(false),
            'charts' => [
                'status' => [
                    'labels' => ['Open', 'Assigned', 'In progress', 'On hold', 'Completed', 'Cancelled'],
                    'data' => [
                        (int) ($statusBreakdown['OPEN'] ?? 0),
                        (int) ($statusBreakdown['ASSIGNED'] ?? 0),
                        (int) ($statusBreakdown['IN_PROGRESS'] ?? 0),
                        (int) ($statusBreakdown['ON_HOLD'] ?? 0),
                        (int) ($statusBreakdown['COMPLETED'] ?? 0),
                        (int) ($statusBreakdown['CANCELLED'] ?? 0),
                    ],
                ],
                'priority' => [
                    'labels' => ['Critical', 'High', 'Medium', 'Low'],
                    'data' => [
                        (int) ($priorityBreakdown['CRITICAL'] ?? 0),
                        (int) ($priorityBreakdown['HIGH'] ?? 0),
                        (int) ($priorityBreakdown['MEDIUM'] ?? 0),
                        (int) ($priorityBreakdown['LOW'] ?? 0),
                    ],
                ],
                'monthly' => $monthly,
                'types' => [
                    'labels' => array_column($typeBreakdown, 'type_name'),
                    'data' => array_map('intval', array_column($typeBreakdown, 'total')),
                ],
                'alerts' => [
                    'labels' => ['Critical', 'High', 'Medium', 'Low'],
                    'data' => array_values($repo->alertsByPriority($filters)),
                ],
            ],
            'printMode' => $this->request->query('print') === '1',
        ]);
    }

    public function export(): void
    {
        $filters = $this->filters();
        $rows = (new ReportRepository($this->db))->workOrders($filters, null);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            $this->abort(500, 'Could not create the export file.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Work order', 'Title', 'Machine', 'Serial', 'Plant', 'Maintenance type',
            'Status', 'Priority', 'Technician', 'Created', 'Scheduled start',
            'Completed', 'Activities', 'Minutes spent',
        ], ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, [
                record_no('WO', (int) $row['work_order_id']),
                $row['title'],
                $row['machine_name'],
                $row['serial_no'],
                $row['plant_name'],
                $row['maintenance_type'],
                labelize($row['work_status']),
                priority_label($row['priority']),
                $row['technician_name'] ?? 'Unassigned',
                $row['created_at'],
                $row['scheduled_start'] ?? '',
                $row['completed_at'] ?? '',
                $row['activity_count'],
                $row['total_minutes'],
            ], ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        Response::download(
            'maintenance-report-' . date('Ymd-His') . '.csv',
            $csv
        );
    }

    private function filters(): array
    {
        $from = (string) $this->request->query('date_from', date('Y-m-01', strtotime('-5 months')));
        $to = (string) $this->request->query('date_to', date('Y-m-d'));

        if (!$this->validDate($from)) {
            $from = date('Y-m-01', strtotime('-5 months'));
        }
        if (!$this->validDate($to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $technicianId = $this->request->query('technician_id', '');
        if ($this->role() === 'TECHNICIAN') {
            $technicianId = $this->userId();
        }

        return [
            'date_from' => $from,
            'date_to' => $to,
            'plant_id' => $this->request->query('plant_id', ''),
            'machine_id' => $this->request->query('machine_id', ''),
            'maintenance_type_id' => $this->request->query('maintenance_type_id', ''),
            'technician_id' => $technicianId,
            'status' => (string) $this->request->query('status', ''),
        ];
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function monthlySeries(array $rows, string $from, string $to): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row['month']] = (int) $row['total'];
        }

        $start = new \DateTimeImmutable(date('Y-m-01', strtotime($from)));
        $end = new \DateTimeImmutable(date('Y-m-01', strtotime($to)));
        $labels = [];
        $values = [];

        while ($start <= $end && count($labels) < 24) {
            $key = $start->format('Y-m');
            $labels[] = $start->format('M y');
            $values[] = $map[$key] ?? 0;
            $start = $start->modify('+1 month');
        }

        return ['labels' => $labels, 'data' => $values];
    }
}
