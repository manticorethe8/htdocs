<?php
/**
 * Leave API
 * Washington Healthcare EMDM
 * REST endpoints for leave operations.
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
            $status = $_GET['status'] ?? '';
            $where = ['1=1'];
            $params = [];
            if ($empId) {
                $where[] = "employee_id = ?";
                $params[] = $empId;
            }
            if ($status) {
                $where[] = "status = ?";
                $params[] = $status;
            }
            $whereSql = implode(' AND ', $where);
            $requests = Database::fetchAll("SELECT * FROM leave_requests WHERE {$whereSql} ORDER BY created_at DESC LIMIT 200", $params);
            Response::success($requests);
            break;

        case 'balances':
            $empId = $_GET['employee_id'] ?? '';
            $year = intval($_GET['year'] ?? date('Y'));
            if (!$empId) {
                Response::error('Employee ID required.');
            }
            $balances = Database::fetchAll(
                "SELECT lb.*, lt.type_name FROM leave_balances lb
                 JOIN leave_types lt ON lb.leave_type_id = lt.id
                 WHERE lb.employee_id = ? AND lb.year = ?",
                [$empId, $year]
            );
            Response::success($balances);
            break;

        default:
            Response::error('Unknown action.', null, 400);
    }
} catch (Exception $e) {
    error_log("[LEAVE API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
