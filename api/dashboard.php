<?php
/**
 * Dashboard API
 * Washington Healthcare EMDM
 * Returns live counts and stats for dashboard widgets.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$role = Auth::role();
$isMA = Auth::isMasterAdmin();

try {
    $data = [
        'total_employees' => 0,
        'active_employees' => 0,
        'pending_leave' => 0,
        'total_alerts' => 0,
        'alert_counts' => ['critical' => 0, 'warning' => 0, 'workforce' => 0, 'security' => 0, 'info' => 0],
    ];

    if ($isMA || RBAC::hasPermission($role, 'employee_view')) {
        $data['total_employees'] = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM employees")['cnt'] ?? 0);
        $data['active_employees'] = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM employees WHERE employment_status = 'active'")['cnt'] ?? 0);
    }

    if ($isMA || RBAC::hasPermission($role, 'leave_view')) {
        $data['pending_leave'] = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM leave_requests WHERE status = 'pending'")['cnt'] ?? 0);
    }

    $data['alert_counts'] = AlertEngine::getAlertCounts();
    $data['total_alerts'] = array_sum($data['alert_counts']);

    Response::success($data);
} catch (Exception $e) {
    error_log("[DASHBOARD API ERROR] " . $e->getMessage());
    Response::error('Failed to load dashboard data.', null, 500);
}
