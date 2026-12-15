<?php
/**
 * Attendance API
 * Washington Healthcare EMDM
 * REST endpoints for attendance operations.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $empId = $_GET['employee_id'] ?? '';
            $dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $where = ["log_date BETWEEN ? AND ?"];
            $params = [$dateFrom, $dateTo];
            if ($empId) {
                $where[] = "employee_id = ?";
                $params[] = $empId;
            }
            $whereSql = implode(' AND ', $where);
            $logs = Database::fetchAll("SELECT * FROM attendance_logs WHERE {$whereSql} ORDER BY log_date DESC LIMIT 500", $params);
            Response::success($logs);
            break;

        case 'today':
            $today = date('Y-m-d');
            $summary = Database::fetchOne(
                "SELECT SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present,
                        SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) as absent,
                        SUM(CASE WHEN status='late' THEN 1 ELSE 0 END) as late
                 FROM attendance_logs WHERE log_date = ?",
                [$today]
            );
            Response::success($summary);
            break;

        default:
            Response::error('Unknown action.', null, 400);
    }
} catch (Exception $e) {
    error_log("[ATTENDANCE API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
