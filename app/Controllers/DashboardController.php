<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DashboardRepository;
use App\Repositories\WorkOrderRepository;
use App\Repositories\AlertRepository;

final class DashboardController extends BaseController
{
    public function index(): void
    {
        $dashboard = new DashboardRepository($this->db);

        $this->render('dashboard/index', [
            'title' => 'Command center',
            'pageTitle' => 'Command center',
            'pageSubtitle' => 'Live maintenance posture across every plant and machine',
            'stats' => $dashboard->stats(),
            'recentAlerts' => $dashboard->recentAlerts(6),
            'upcomingSchedules' => $dashboard->upcomingSchedules(5),
            'dailySchedules' => $dashboard->dailySchedules(4),
            'activeWorkOrders' => $dashboard->activeWorkOrders(5),
            'machines' => $dashboard->machineOverview(6),
            'technicians' => $dashboard->technicianWorkload(5),
        ]);
    }

    public function api(): void
    {
        $dashboard = new DashboardRepository($this->db);
        $stats = $dashboard->stats();
        $monthly = $this->monthlySeries($dashboard->monthlyCompletions(6));
        $typeSplit = $dashboard->maintenanceTypeSplit();
        $daily = $dashboard->dailyOperations(7);

        $this->json([
            'ok' => true,
            'generated_at' => date('Y-m-d H:i:s'),
            'stats' => $stats,
            'charts' => [
                'alert_priority' => [
                    'labels' => ['Critical', 'High', 'Medium', 'Low'],
                    'data' => array_values($dashboard->alertsByPriority()),
                ],
                'work_order_status' => [
                    'labels' => ['Open', 'Assigned', 'In progress', 'On hold', 'Completed', 'Cancelled'],
                    'data' => array_values($dashboard->workOrdersByStatus()),
                ],
                'monthly_completions' => $monthly,
                'daily_operations' => [
                    'labels' => array_column($daily, 'label'),
                    'alerts' => array_map('intval', array_column($daily, 'alerts')),
                    'completed' => array_map('intval', array_column($daily, 'completed')),
                ],
                'maintenance_types' => [
                    'labels' => array_column($typeSplit, 'type_name'),
                    'data' => array_map('intval', array_column($typeSplit, 'total')),
                ],
            ],
            'recent_activity' => [
                'alerts' => (new AlertRepository($this->db))->recent(5),
                'work_orders' => (new WorkOrderRepository($this->db))->recent(5),
            ],
        ]);
    }

    private function monthlySeries(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row['month']] = (int) $row['total'];
        }

        $labels = [];
        $values = [];
        $start = new \DateTimeImmutable('first day of -5 months');

        for ($i = 0; $i < 6; $i++) {
            $month = $start->modify("+{$i} months")->format('Y-m');
            $labels[] = $start->modify("+{$i} months")->format('M');
            $values[] = $map[$month] ?? 0;
        }

        return ['labels' => $labels, 'data' => $values];
    }
}
