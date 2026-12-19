<?php
/**
 * Payroll API
 * Washington Healthcare EMDM
 * REST endpoints for payroll operations.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$role = Auth::role();
$isMA = Auth::isMasterAdmin();

if (!$isMA && !RBAC::hasPermission($role, 'payroll_view')) {
    Response::error('Forbidden.', null, 403);
}

$action = $_GET['action'] ?? 'runs';

try {
    switch ($action) {
        case 'runs':
            $runs = Database::fetchAll("SELECT * FROM payroll_runs ORDER BY run_date DESC LIMIT 50");
            Response::success($runs);
            break;

        case 'payslip':
            $recordId = intval($_GET['record_id'] ?? 0);
            if (!$recordId) {
                Response::error('Record ID required.');
            }
            $record = Database::fetchOne(
                "SELECT pr.*, e.first_name, e.father_name
                 FROM payroll_records pr
                 JOIN employees e ON pr.employee_id = e.employee_id
                 WHERE pr.id = ?",
                [$recordId]
            );
            if (!$record) {
                Response::error('Payslip not found.', null, 404);
            }
            // RBAC check
            if (!$isMA && !RBAC::hasPermission($role, 'payroll_view')) {
                $currentUser = Auth::user();
                if ($currentUser['employee_id'] !== $record['employee_id']) {
                    Response::error('Forbidden.', null, 403);
                }
            }
            Response::success($record);
            break;

        case 'summary':
            $year = intval($_GET['year'] ?? date('Y'));
            $summary = Database::fetchAll(
                "SELECT pay_period_month, SUM(total_gross) as gross, SUM(total_tax) as tax, SUM(total_net) as net
                 FROM payroll_runs
                 WHERE pay_period_year = ?
                 GROUP BY pay_period_month
                 ORDER BY pay_period_month",
                [$year]
            );
            Response::success($summary);
            break;

        default:
            Response::error('Unknown action.', null, 400);
    }
} catch (Exception $e) {
    error_log("[PAYROLL API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
