<?php
/**
 * Employee Search
 * Washington Healthcare EMDM
 * AJAX endpoint for live employee search.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) {
    Response::success([]);
}

$role = Auth::role();
$isMA = Auth::isMasterAdmin();
$userId = Auth::id();

$where = ['(e.first_name LIKE ? OR e.father_name LIKE ? OR e.employee_id LIKE ?)'];
$params = ["%{$query}%", "%{$query}%", "%{$query}%"];

if (!$isMA && $role === 'DEPT_HEAD') {
    $headDept = Database::fetchOne("SELECT department_id FROM employees WHERE system_user_id = ? LIMIT 1", [$userId]);
    if ($headDept && $headDept['department_id']) {
        $where[] = "e.department_id = ?";
        $params[] = $headDept['department_id'];
    }
}

$whereSql = implode(' AND ', $where);

try {
    $results = Database::fetchAll(
        "SELECT e.employee_id, e.first_name, e.father_name, e.email, d.department_name
         FROM employees e
         LEFT JOIN departments d ON e.department_id = d.id
         WHERE {$whereSql}
         LIMIT 20",
        $params
    );
    Response::success($results);
} catch (Exception $e) {
    Response::error('Search failed.', null, 500);
}
