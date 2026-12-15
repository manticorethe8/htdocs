<?php
/**
 * Alerts API
 * Washington Healthcare EMDM
 * Live alert counts and full alert list.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    Response::error('Unauthorized.', null, 401);
}

$action = $_GET['action'] ?? 'counts';

try {
    switch ($action) {
        case 'counts':
            $counts = AlertEngine::getAlertCounts();
            Response::success($counts);
            break;

        case 'list':
            $type = $_GET['type'] ?? '';
            $limit = min(100, max(1, intval($_GET['limit'] ?? 20)));

            $where = ['is_resolved = 0'];
            $params = [];
            if ($type) {
                $where[] = "alert_type = ?";
                $params[] = $type;
            }
            $whereSql = implode(' AND ', $where);

            $alerts = Database::fetchAll(
                "SELECT * FROM system_alerts WHERE {$whereSql} ORDER BY triggered_at DESC LIMIT ?",
                array_merge($params, [$limit])
            );
            Response::success($alerts);
            break;

        case 'resolve':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                Response::error('POST required.', null, 405);
            }
            $alertId = intval($_POST['alert_id'] ?? 0);
            $notes = trim($_POST['notes'] ?? '');
            if (!$alertId) {
                Response::error('Alert ID required.');
            }
            Database::query(
                "UPDATE system_alerts SET is_resolved = 1, resolved_at = NOW(), resolution_notes = ?, acknowledged_by = ? WHERE id = ?",
                [$notes, Auth::id(), $alertId]
            );
            Response::success([], 'Alert resolved.');
            break;

        default:
            Response::error('Unknown action.', null, 400);
    }
} catch (Exception $e) {
    error_log("[ALERTS API ERROR] " . $e->getMessage());
    Response::error('Failed to process alert request.', null, 500);
}
