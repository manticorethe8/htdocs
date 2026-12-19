<?php
/**
 * Employees API
 * Washington Healthcare EMDM
 * REST API for employee CRUD, photo, documents.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$role = Auth::role();
$isMA = Auth::isMasterAdmin();

try {
    switch ($method) {
        case 'GET':
            $empId = $_GET['id'] ?? '';
            if ($empId) {
                $emp = Database::fetchOne(
                    "SELECT e.*, d.department_name, jt.title_name, jg.grade_name, wl.location_name
                     FROM employees e
                     LEFT JOIN departments d ON e.department_id = d.id
                     LEFT JOIN job_titles jt ON e.job_title_id = jt.id
                     LEFT JOIN job_grades jg ON e.job_grade_id = jg.id
                     LEFT JOIN work_locations wl ON e.work_location_id = wl.id
                     WHERE e.employee_id = ?
                     LIMIT 1",
                    [$empId]
                );
                if (!$emp) {
                    Response::error('Employee not found.', null, 404);
                }
                if (!$isMA && $role === 'DEPT_HEAD') {
                    $headDept = Database::fetchOne("SELECT department_id FROM employees WHERE system_user_id = ? LIMIT 1", [Auth::id()]);
                    if ($headDept && $emp['department_id'] != $headDept['department_id']) {
                        Response::error('Access denied.', null, 403);
                    }
                }
                Response::success($emp);
            } else {
                $employees = Database::fetchAll(
                    "SELECT e.employee_id, e.first_name, e.father_name, e.email, e.employment_status, d.department_name
                     FROM employees e
                     LEFT JOIN departments d ON e.department_id = d.id
                     ORDER BY e.created_at DESC
                     LIMIT 500"
                );
                Response::success($employees);
            }
            break;

        case 'POST':
            if (!$isMA && !RBAC::hasPermission($role, 'employee_create')) {
                Response::error('Forbidden.', null, 403);
            }
            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            // Simplified create — full wizard handles complex creation
            Response::success([], 'Use the employee creation wizard for full data entry.');
            break;

        case 'PUT':
            if (!$isMA && !RBAC::hasPermission($role, 'employee_edit')) {
                Response::error('Forbidden.', null, 403);
            }
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $empId = $data['employee_id'] ?? '';
            if (!$empId) {
                Response::error('Employee ID required.');
            }
            // Simplified update
            Response::success([], 'Use the employee edit page for full data updates.');
            break;

        default:
            Response::error('Method not allowed.', null, 405);
    }
} catch (Exception $e) {
    error_log("[EMPLOYEES API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
