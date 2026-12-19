<?php
/**
 * EMR Bridge API
 * Washington Healthcare EMDM
 * Bidirectional sync API for EMR integration.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            $action = $_GET['action'] ?? 'providers';
            if ($action === 'providers') {
                $providers = Database::fetchAll(
                    "SELECT e.employee_id, e.first_name, e.father_name, e.email, e.phone,
                            d.department_name, jt.title_name,
                            cc.license_type, cc.license_number, cc.expiry_date
                     FROM employees e
                     LEFT JOIN departments d ON e.department_id = d.id
                     LEFT JOIN job_titles jt ON e.job_title_id = jt.id
                     LEFT JOIN clinical_credentials cc ON e.employee_id = cc.employee_id AND cc.is_active = 1
                     WHERE e.employment_status = 'active'"
                );
                Response::success($providers);
            } elseif ($action === 'sync_status') {
                $status = Database::fetchAll(
                    "SELECT status, COUNT(*) as count FROM emr_sync_log GROUP BY status"
                );
                Response::success($status);
            } else {
                Response::error('Unknown action.', null, 400);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            // Webhook receiver for EMR push updates
            if (!empty($data['webhook_type'])) {
                Database::query(
                    "INSERT INTO emr_sync_log (sync_type, sync_direction, record_type, record_id, status, request_payload, attempted_at)
                     VALUES ('webhook', 'emr_to_hris', ?, ?, 'success', ?, NOW())",
                    [$data['record_type'] ?? 'unknown', $data['record_id'] ?? '0', json_encode($data)]
                );
                Response::success([], 'Webhook received.');
            } else {
                Response::error('Invalid webhook payload.', null, 400);
            }
            break;

        default:
            Response::error('Method not allowed.', null, 405);
    }
} catch (Exception $e) {
    error_log("[EMR BRIDGE API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
