<?php

declare(strict_types=1);

/**
 * Optional demo data for local development and presentation.
 *
 * Safe to run more than once: existing users, machines, schedules,
 * alerts and work orders are detected and not duplicated.
 *
 * Demo credentials:
 *   admin    / Admin@12345    (ADMIN)
 *   manager  / Manager@12345  (MANAGER)
 *   tech1    / Tech@12345     (TECHNICIAN)
 *   tech2    / Tech@12345     (TECHNICIAN)
 *   viewer   / Viewer@12345   (VIEWER)
 */

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Core\Database;
use App\Repositories\MachineRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkOrderRepository;
use App\Services\AlertService;
use App\Services\ScheduleService;
use App\Services\WorkOrderService;

$db = Database::pdo();
$today = new DateTimeImmutable('today');
$users = new UserRepository($db);
$machines = new MachineRepository($db);
$schedules = new ScheduleRepository($db);
$workOrders = new WorkOrderRepository($db);

function ensureUser(UserRepository $repo, string $username, string $email, string $name, string $role, string $password): int
{
    $stmt = Database::pdo()->prepare(
        'SELECT user_id FROM USER_ACCOUNT WHERE username = :username OR email = :email LIMIT 1'
    );
    $stmt->execute(['username' => $username, 'email' => $email]);
    $existingId = $stmt->fetchColumn();
    if ($existingId !== false) {
        fwrite(STDOUT, "  user exists: {$username}\n");
        return (int) $existingId;
    }
    $id = $repo->create([
        'username' => $username,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => $name,
        'role' => $role,
        'is_active' => true,
    ]);
    fwrite(STDOUT, "  user created: {$username}\n");
    return $id;
}

function referenceId(PDO $db, string $table, string $column, string $value): int
{
    $allowed = [
        'PLANT' => 'plant_id',
        'MACHINE_TYPE' => 'machine_type_id',
        'MAINTENANCE_TYPE' => 'maintenance_type_id',
    ];
    if (!isset($allowed[$table])) {
        throw new RuntimeException('Invalid reference table.');
    }
    $stmt = $db->prepare("SELECT {$allowed[$table]} FROM {$table} WHERE {$column} = :value LIMIT 1");
    $stmt->execute(['value' => $value]);
    $id = $stmt->fetchColumn();
    if ($id === false) {
        throw new RuntimeException("Missing reference value {$table}.{$column} = {$value}. Run database/03_reference_seed.sql first.");
    }
    return (int) $id;
}

function ensureMachine(PDO $db, MachineRepository $repo, array $data): int
{
    $stmt = $db->prepare('SELECT machine_id FROM MACHINE WHERE serial_no = :serial LIMIT 1');
    $stmt->execute(['serial' => $data['serial_no']]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        fwrite(STDOUT, "  machine exists: {$data['serial_no']}\n");
        return (int) $id;
    }
    $id = $repo->create($data);
    fwrite(STDOUT, "  machine created: {$data['serial_no']}\n");
    return $id;
}

function ensureSchedule(ScheduleRepository $repo, array $data): int
{
    $stmt = Database::pdo()->prepare(
        'SELECT schedule_id FROM MAINTENANCE_SCHEDULE WHERE machine_id = :machine_id AND schedule_name = :name LIMIT 1'
    );
    $stmt->execute(['machine_id' => $data['machine_id'], 'name' => $data['schedule_name']]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        fwrite(STDOUT, "  schedule exists: {$data['schedule_name']}\n");
        return (int) $id;
    }
    $id = $repo->create($data);
    fwrite(STDOUT, "  schedule created: {$data['schedule_name']}\n");
    return $id;
}

fwrite(STDOUT, "Seeding NEXORA demo data...\n");

$adminExisted = (int) Database::pdo()->query(
    "SELECT COUNT(*) FROM USER_ACCOUNT WHERE username = 'admin' OR email = 'admin@nexora.local'"
)->fetchColumn() > 0;
$adminId = ensureUser($users, 'admin', 'admin@nexora.local', 'System Administrator', 'ADMIN', 'Admin@12345');
$managerId = ensureUser($users, 'manager', 'manager@nexora.local', 'Maintenance Manager', 'MANAGER', 'Manager@12345');
$tech1Id = ensureUser($users, 'tech1', 'tech1@nexora.local', 'Technician One', 'TECHNICIAN', 'Tech@12345');
$tech2Id = ensureUser($users, 'tech2', 'tech2@nexora.local', 'Technician Two', 'TECHNICIAN', 'Tech@12345');
ensureUser($users, 'viewer', 'viewer@nexora.local', 'Read Only Viewer', 'VIEWER', 'Viewer@12345');

$plants = [
    'north' => referenceId($db, 'PLANT', 'plant_name', 'North Plant'),
    'south' => referenceId($db, 'PLANT', 'plant_name', 'South Plant'),
    'east' => referenceId($db, 'PLANT', 'plant_name', 'East Plant'),
];
$machineTypes = [
    'compressor' => referenceId($db, 'MACHINE_TYPE', 'type_name', 'Compressor'),
    'pump' => referenceId($db, 'MACHINE_TYPE', 'type_name', 'Pump'),
    'turbine' => referenceId($db, 'MACHINE_TYPE', 'type_name', 'Turbine'),
    'conveyor' => referenceId($db, 'MACHINE_TYPE', 'type_name', 'Conveyor'),
    'cooling' => referenceId($db, 'MACHINE_TYPE', 'type_name', 'Cooling Unit'),
];
$maintenanceTypes = [
    'preventive' => referenceId($db, 'MAINTENANCE_TYPE', 'type_name', 'Preventive'),
    'corrective' => referenceId($db, 'MAINTENANCE_TYPE', 'type_name', 'Corrective'),
    'emergency' => referenceId($db, 'MAINTENANCE_TYPE', 'type_name', 'Emergency'),
    'inspection' => referenceId($db, 'MAINTENANCE_TYPE', 'type_name', 'Inspection'),
    'calibration' => referenceId($db, 'MAINTENANCE_TYPE', 'type_name', 'Calibration'),
];

$machineIds = [
    'cmp201' => ensureMachine($db, $machines, [
        'plant_id' => $plants['north'], 'machine_type_id' => $machineTypes['compressor'],
        'machine_name' => 'Compressor C-201', 'serial_no' => 'CMP-201',
        'installation_date' => '2024-01-15', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Primary plant air compressor. Critical for production line A.',
    ]),
    'pump301' => ensureMachine($db, $machines, [
        'plant_id' => $plants['north'], 'machine_type_id' => $machineTypes['pump'],
        'machine_name' => 'Pump P-301', 'serial_no' => 'PMP-301',
        'installation_date' => '2024-03-20', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Cooling water circulation pump.',
    ]),
    'turbine101' => ensureMachine($db, $machines, [
        'plant_id' => $plants['south'], 'machine_type_id' => $machineTypes['turbine'],
        'machine_name' => 'Turbine T-101', 'serial_no' => 'TRB-101',
        'installation_date' => '2023-11-02', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Steam turbine. Major overhaul due.',
    ]),
    'conveyor410' => ensureMachine($db, $machines, [
        'plant_id' => $plants['south'], 'machine_type_id' => $machineTypes['conveyor'],
        'machine_name' => 'Conveyor CV-410', 'serial_no' => 'CNV-410',
        'installation_date' => '2025-02-12', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Bulk material transfer conveyor.',
    ]),
    'cooling220' => ensureMachine($db, $machines, [
        'plant_id' => $plants['east'], 'machine_type_id' => $machineTypes['cooling'],
        'machine_name' => 'Cooling Unit CU-220', 'serial_no' => 'CLG-220',
        'installation_date' => '2024-08-05', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Process cooling unit serving the east plant.',
    ]),
    'cmp202' => ensureMachine($db, $machines, [
        'plant_id' => $plants['east'], 'machine_type_id' => $machineTypes['compressor'],
        'machine_name' => 'Compressor C-202', 'serial_no' => 'CMP-202',
        'installation_date' => '2025-05-20', 'machine_status' => 'OPERATIONAL',
        'notes' => 'Standby compressor for the east plant.',
    ]),
];

$scheduleIds = [
    'cmp201' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['cmp201'], 'maintenance_type_id' => $maintenanceTypes['preventive'],
        'created_by' => $managerId, 'schedule_name' => 'Quarterly compressor service',
        'description' => 'Inspect filters, oil level, belts, couplings and safety devices.',
        'frequency_value' => 3, 'frequency_unit' => 'MONTHS',
        'last_maintenance_date' => $today->modify('-80 days')->format('Y-m-d'),
        'next_due_date' => $today->modify('+7 days')->format('Y-m-d'),
        'reminder_days' => 14, 'schedule_status' => 'ACTIVE',
    ]),
    'pump301' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['pump301'], 'maintenance_type_id' => $maintenanceTypes['inspection'],
        'created_by' => $managerId, 'schedule_name' => 'Monthly pump inspection',
        'description' => 'Check seals, bearings, vibration, pressure and flow.',
        'frequency_value' => 1, 'frequency_unit' => 'MONTHS',
        'last_maintenance_date' => $today->modify('-1 month')->format('Y-m-d'),
        'next_due_date' => $today->format('Y-m-d'),
        'reminder_days' => 7, 'schedule_status' => 'ACTIVE',
    ]),
    'turbine101' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['turbine101'], 'maintenance_type_id' => $maintenanceTypes['preventive'],
        'created_by' => $managerId, 'schedule_name' => 'Turbine major overhaul',
        'description' => 'Full overhaul: bearings, seals, alignment, governor check and performance test.',
        'frequency_value' => 6, 'frequency_unit' => 'MONTHS',
        'last_maintenance_date' => $today->modify('-7 months')->format('Y-m-d'),
        'next_due_date' => $today->modify('-10 days')->format('Y-m-d'),
        'reminder_days' => 30, 'schedule_status' => 'ACTIVE',
    ]),
    'conveyor410' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['conveyor410'], 'maintenance_type_id' => $maintenanceTypes['preventive'],
        'created_by' => $managerId, 'schedule_name' => 'Conveyor belt alignment',
        'description' => 'Check belt tension, tracking, rollers and guards.',
        'frequency_value' => 2, 'frequency_unit' => 'WEEKS',
        'last_maintenance_date' => $today->modify('-10 days')->format('Y-m-d'),
        'next_due_date' => $today->modify('+4 days')->format('Y-m-d'),
        'reminder_days' => 7, 'schedule_status' => 'ACTIVE',
    ]),
    'cooling220' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['cooling220'], 'maintenance_type_id' => $maintenanceTypes['calibration'],
        'created_by' => $managerId, 'schedule_name' => 'Cooling unit calibration',
        'description' => 'Calibrate temperature sensors and inspect the refrigerant circuit.',
        'frequency_value' => 6, 'frequency_unit' => 'MONTHS',
        'last_maintenance_date' => $today->modify('-5 months')->format('Y-m-d'),
        'next_due_date' => $today->modify('+30 days')->format('Y-m-d'),
        'reminder_days' => 10, 'schedule_status' => 'ACTIVE',
    ]),
    'cmp202' => ensureSchedule($schedules, [
        'machine_id' => $machineIds['cmp202'], 'maintenance_type_id' => $maintenanceTypes['preventive'],
        'created_by' => $managerId, 'schedule_name' => 'Compressor annual service',
        'description' => 'Annual service and safety inspection.',
        'frequency_value' => 1, 'frequency_unit' => 'YEARS',
        'last_maintenance_date' => $today->modify('-11 months')->format('Y-m-d'),
        'next_due_date' => $today->modify('+25 days')->format('Y-m-d'),
        'reminder_days' => 30, 'schedule_status' => 'ACTIVE',
    ]),
];

fwrite(STDOUT, "Running alert scan...\n");
$alertSummary = AlertService::make($db)->generateAutomatic(false, false);
fwrite(STDOUT, sprintf(
    "  alerts: %d created, %d escalated, %d skipped, %d errors\n",
    $alertSummary['created'], $alertSummary['escalated'], $alertSummary['skipped'], $alertSummary['errors']
));

$alertForSchedule = static function (int $scheduleId) use ($db): ?array {
    $stmt = $db->prepare(
        "SELECT * FROM ALERT WHERE schedule_id = :id AND alert_type <> 'MANUAL'
         AND alert_status NOT IN ('RESOLVED','DISMISSED') ORDER BY alert_id DESC LIMIT 1"
    );
    $stmt->execute(['id' => $scheduleId]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
};

$workOrderService = WorkOrderService::make($db);

// In-progress work order for the overdue turbine alert.
$turbineAlert = $alertForSchedule($scheduleIds['turbine101']);
if ($turbineAlert !== null && $workOrders->findByAlert((int) $turbineAlert['alert_id']) === null) {
    $woId = $workOrderService->create([
        'machine_id' => $machineIds['turbine101'],
        'maintenance_type_id' => $maintenanceTypes['preventive'],
        'schedule_id' => $scheduleIds['turbine101'],
        'alert_id' => (int) $turbineAlert['alert_id'],
        'assigned_user_id' => $tech1Id,
        'title' => 'Turbine T-101 major overhaul',
        'work_description' => 'Inspect bearings and seals, verify alignment and execute the overhaul plan.',
        'priority' => 'CRITICAL',
        'scheduled_start' => $today->modify('+1 day')->format('Y-m-d') . ' 08:30:00',
    ], $managerId);
    $workOrderService->start($woId, $tech1Id, 'TECHNICIAN');
    $workOrderService->addActivity($woId, [
        'activity_type' => 'INSPECTION',
        'activity_description' => 'Initial inspection completed. Bearing vibration is above baseline; overhaul kit prepared.',
        'time_spent_minutes' => 75,
    ], $tech1Id, 'TECHNICIAN');
    fwrite(STDOUT, "  work order created and started: turbine overhaul\n");
}

// Assigned work order for the due pump alert.
$pumpAlert = $alertForSchedule($scheduleIds['pump301']);
if ($pumpAlert !== null && $workOrders->findByAlert((int) $pumpAlert['alert_id']) === null) {
    $workOrderService->create([
        'machine_id' => $machineIds['pump301'],
        'maintenance_type_id' => $maintenanceTypes['inspection'],
        'schedule_id' => $scheduleIds['pump301'],
        'alert_id' => (int) $pumpAlert['alert_id'],
        'assigned_user_id' => $tech2Id,
        'title' => 'Pump P-301 monthly inspection',
        'work_description' => 'Inspect seals, bearings and pressure. Verify flow against the operating baseline.',
        'priority' => 'HIGH',
        'scheduled_start' => $today->modify('+1 day')->format('Y-m-d') . ' 10:00:00',
    ], $managerId);
    fwrite(STDOUT, "  work order created: pump inspection\n");
}

// Completed historical work order for the cooling unit.
$existingCoolingWo = $db->prepare(
    'SELECT work_order_id, work_status FROM MAINTENANCE_WORK_ORDER WHERE machine_id = :machine_id AND title = :title LIMIT 1'
);
$existingCoolingWo->execute(['machine_id' => $machineIds['cooling220'], 'title' => 'Cooling unit CU-220 calibration']);
$coolingRow = $existingCoolingWo->fetch();
if ($coolingRow === false) {
    $coolingWoId = $workOrderService->create([
        'machine_id' => $machineIds['cooling220'],
        'maintenance_type_id' => $maintenanceTypes['calibration'],
        'schedule_id' => $scheduleIds['cooling220'],
        'assigned_user_id' => $tech2Id,
        'title' => 'Cooling unit CU-220 calibration',
        'work_description' => 'Six-month calibration and inspection of the process cooling unit.',
        'priority' => 'MEDIUM',
        'scheduled_start' => $today->modify('-1 day')->format('Y-m-d') . ' 09:00:00',
    ], $managerId);
    $workOrderService->start($coolingWoId, $tech2Id, 'TECHNICIAN');
    $workOrderService->addActivity($coolingWoId, [
        'activity_type' => 'INSPECTION',
        'activity_description' => 'Temperature probe response checked. No refrigerant leaks found.',
        'time_spent_minutes' => 45,
    ], $tech2Id, 'TECHNICIAN');
    $workOrderService->complete($coolingWoId, [
        'completion_notes' => 'Calibration completed and verified against the reference instrument. Unit returned to service.',
        'time_spent_minutes' => 30,
    ], $tech2Id, 'TECHNICIAN');
    fwrite(STDOUT, "  work order completed: cooling unit calibration\n");
} elseif (!in_array($coolingRow['work_status'], ['COMPLETED', 'CANCELLED'], true)) {
    $coolingWoId = (int) $coolingRow['work_order_id'];
    if ($coolingRow['work_status'] === 'ASSIGNED') {
        $workOrderService->start($coolingWoId, $tech2Id, 'TECHNICIAN');
    }
    $hasInspection = $db->prepare(
        "SELECT COUNT(*) FROM MAINTENANCE_ACTIVITY WHERE work_order_id = :id AND activity_type = 'INSPECTION'"
    );
    $hasInspection->execute(['id' => $coolingWoId]);
    if ((int) $hasInspection->fetchColumn() === 0) {
        $workOrderService->addActivity($coolingWoId, [
            'activity_type' => 'INSPECTION',
            'activity_description' => 'Temperature probe response checked. No refrigerant leaks found.',
            'time_spent_minutes' => 45,
        ], $tech2Id, 'TECHNICIAN');
    }
    $workOrderService->complete($coolingWoId, [
        'completion_notes' => 'Calibration completed and verified against the reference instrument. Unit returned to service.',
        'time_spent_minutes' => 30,
    ], $tech2Id, 'TECHNICIAN');
    fwrite(STDOUT, "  existing work order completed: cooling unit calibration\n");
}

// Manual alert example.
$manualStmt = $db->prepare(
    "SELECT alert_id FROM ALERT WHERE machine_id = :machine_id AND alert_type = 'MANUAL' AND title = :title LIMIT 1"
);
$manualStmt->execute([
    'machine_id' => $machineIds['cmp202'],
    'title' => 'Abnormal vibration observed on standby compressor',
]);
if ($manualStmt->fetchColumn() === false) {
    AlertService::make($db)->createManual([
        'machine_id' => $machineIds['cmp202'],
        'schedule_id' => null,
        'title' => 'Abnormal vibration observed on standby compressor',
        'description' => 'Operators reported increased vibration during the monthly test run. Inspect mounts and alignment before returning to standby duty.',
        'priority' => 'HIGH',
        'due_date' => $today->modify('+3 days')->format('Y-m-d'),
    ], $managerId);
    fwrite(STDOUT, "  manual alert created: standalone compressor vibration\n");
}

fwrite(STDOUT, "\nDemo data ready.\n");
fwrite(STDOUT, "Sign in with:\n");
if (!$adminExisted) {
    fwrite(STDOUT, "  admin   / Admin@12345\n");
} else {
    fwrite(STDOUT, "  admin   / (password already configured for this account)\n");
}
fwrite(STDOUT, "  manager / Manager@12345\n");
fwrite(STDOUT, "  tech1   / Tech@12345\n");
fwrite(STDOUT, "  viewer  / Viewer@12345\n");
