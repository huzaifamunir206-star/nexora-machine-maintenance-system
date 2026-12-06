<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Response;

$allRoles = ['ADMIN', 'MANAGER', 'TECHNICIAN', 'VIEWER'];
$managers = ['ADMIN', 'MANAGER'];
$operators = ['ADMIN', 'MANAGER', 'TECHNICIAN'];
$admin = ['ADMIN'];

return [
    // Public / authentication
    ['method' => 'GET', 'path' => '/', 'handler' => static function (): void {
        Response::redirect(Auth::check() ? '/dashboard' : '/login');
    }, 'guest' => true],
    ['method' => 'GET', 'path' => '/login', 'handler' => 'AuthController@showLogin', 'guest' => true],
    ['method' => 'POST', 'path' => '/login', 'handler' => 'AuthController@login', 'guest' => true],
    ['method' => 'POST', 'path' => '/logout', 'handler' => 'AuthController@logout', 'roles' => $allRoles],

    // Dashboard
    ['method' => 'GET', 'path' => '/dashboard', 'handler' => 'DashboardController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/api/dashboard', 'handler' => 'DashboardController@api', 'roles' => $allRoles],

    // Profile
    ['method' => 'GET', 'path' => '/profile', 'handler' => 'AuthController@showProfile', 'roles' => $allRoles],
    ['method' => 'POST', 'path' => '/profile/password', 'handler' => 'AuthController@updatePassword', 'roles' => $allRoles],

    // Plants
    ['method' => 'GET', 'path' => '/plants', 'handler' => 'PlantController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/plants/create', 'handler' => 'PlantController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/plants', 'handler' => 'PlantController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/plants/{id}/edit', 'handler' => 'PlantController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/plants/{id}', 'handler' => 'PlantController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/plants/{id}/delete', 'handler' => 'PlantController@destroy', 'roles' => $managers],

    // Machine types
    ['method' => 'GET', 'path' => '/machine-types', 'handler' => 'MachineTypeController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/machine-types/create', 'handler' => 'MachineTypeController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machine-types', 'handler' => 'MachineTypeController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/machine-types/{id}/edit', 'handler' => 'MachineTypeController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machine-types/{id}', 'handler' => 'MachineTypeController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machine-types/{id}/delete', 'handler' => 'MachineTypeController@destroy', 'roles' => $managers],

    // Maintenance types
    ['method' => 'GET', 'path' => '/maintenance-types', 'handler' => 'MaintenanceTypeController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/maintenance-types/create', 'handler' => 'MaintenanceTypeController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/maintenance-types', 'handler' => 'MaintenanceTypeController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/maintenance-types/{id}/edit', 'handler' => 'MaintenanceTypeController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/maintenance-types/{id}', 'handler' => 'MaintenanceTypeController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/maintenance-types/{id}/delete', 'handler' => 'MaintenanceTypeController@destroy', 'roles' => $managers],

    // Machines
    ['method' => 'GET', 'path' => '/machines', 'handler' => 'MachineController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/machines/create', 'handler' => 'MachineController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machines', 'handler' => 'MachineController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/machines/{id}', 'handler' => 'MachineController@show', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/machines/{id}/edit', 'handler' => 'MachineController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machines/{id}', 'handler' => 'MachineController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/machines/{id}/delete', 'handler' => 'MachineController@destroy', 'roles' => $managers],

    // Schedules
    ['method' => 'GET', 'path' => '/schedules', 'handler' => 'ScheduleController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/schedules/create', 'handler' => 'ScheduleController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/schedules', 'handler' => 'ScheduleController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/schedules/{id}', 'handler' => 'ScheduleController@show', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/schedules/{id}/edit', 'handler' => 'ScheduleController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/schedules/{id}', 'handler' => 'ScheduleController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/schedules/{id}/pause', 'handler' => 'ScheduleController@pause', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/schedules/{id}/resume', 'handler' => 'ScheduleController@resume', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/schedules/{id}/cancel', 'handler' => 'ScheduleController@cancel', 'roles' => $managers],

    // Alerts
    ['method' => 'GET', 'path' => '/alerts', 'handler' => 'AlertController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/alerts/create', 'handler' => 'AlertController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/alerts', 'handler' => 'AlertController@store', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/alerts/scan', 'handler' => 'AlertController@scan', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/alerts/{id}', 'handler' => 'AlertController@show', 'roles' => $allRoles],
    ['method' => 'POST', 'path' => '/alerts/{id}/acknowledge', 'handler' => 'AlertController@acknowledge', 'roles' => $operators],
    ['method' => 'POST', 'path' => '/alerts/{id}/dismiss', 'handler' => 'AlertController@dismiss', 'roles' => $managers],

    // Work orders
    ['method' => 'GET', 'path' => '/work-orders', 'handler' => 'WorkOrderController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/work-orders/create', 'handler' => 'WorkOrderController@create', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/work-orders', 'handler' => 'WorkOrderController@store', 'roles' => $managers],
    ['method' => 'GET', 'path' => '/work-orders/{id}', 'handler' => 'WorkOrderController@show', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/work-orders/{id}/edit', 'handler' => 'WorkOrderController@edit', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/work-orders/{id}', 'handler' => 'WorkOrderController@update', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/work-orders/{id}/start', 'handler' => 'WorkOrderController@start', 'roles' => $operators],
    ['method' => 'POST', 'path' => '/work-orders/{id}/hold', 'handler' => 'WorkOrderController@hold', 'roles' => $operators],
    ['method' => 'POST', 'path' => '/work-orders/{id}/resume', 'handler' => 'WorkOrderController@resume', 'roles' => $operators],
    ['method' => 'POST', 'path' => '/work-orders/{id}/complete', 'handler' => 'WorkOrderController@complete', 'roles' => $operators],
    ['method' => 'POST', 'path' => '/work-orders/{id}/cancel', 'handler' => 'WorkOrderController@cancel', 'roles' => $managers],
    ['method' => 'POST', 'path' => '/work-orders/{id}/activities', 'handler' => 'WorkOrderController@addActivity', 'roles' => $operators],

    // Maintenance history
    ['method' => 'GET', 'path' => '/history', 'handler' => 'ActivityController@index', 'roles' => $allRoles],

    // Notifications
    ['method' => 'GET', 'path' => '/notifications', 'handler' => 'NotificationController@index', 'roles' => $allRoles],
    ['method' => 'POST', 'path' => '/notifications/read-all', 'handler' => 'NotificationController@markAllRead', 'roles' => $allRoles],
    ['method' => 'POST', 'path' => '/notifications/{id}/read', 'handler' => 'NotificationController@markRead', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/api/notifications', 'handler' => 'NotificationController@apiUnread', 'roles' => $allRoles],

    // Reports
    ['method' => 'GET', 'path' => '/reports', 'handler' => 'ReportController@index', 'roles' => $allRoles],
    ['method' => 'GET', 'path' => '/reports/export', 'handler' => 'ReportController@export', 'roles' => $allRoles],

    // Users
    ['method' => 'GET', 'path' => '/users', 'handler' => 'UserController@index', 'roles' => $admin],
    ['method' => 'GET', 'path' => '/users/create', 'handler' => 'UserController@create', 'roles' => $admin],
    ['method' => 'POST', 'path' => '/users', 'handler' => 'UserController@store', 'roles' => $admin],
    ['method' => 'GET', 'path' => '/users/{id}/edit', 'handler' => 'UserController@edit', 'roles' => $admin],
    ['method' => 'POST', 'path' => '/users/{id}', 'handler' => 'UserController@update', 'roles' => $admin],
    ['method' => 'POST', 'path' => '/users/{id}/password', 'handler' => 'UserController@resetPassword', 'roles' => $admin],
];
