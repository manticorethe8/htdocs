<?php
/**
 * Master Admin Users API
 * Washington Healthcare EMDM
 * REST endpoints for user management operations.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

header('Content-Type: application/json');

if (!Auth::isMasterAdmin()) {
    Response::error('Unauthorized. Master Admin access required.', null, 403);
}

$method = $_SERVER['REQUEST_METHOD'];
$maAccountId = (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'];

try {
    switch ($method) {
        case 'GET':
            $userId = intval($_GET['id'] ?? 0);
            if ($userId) {
                $user = Database::fetchOne("SELECT id, username, email, first_name, last_name, phone, is_active, created_at FROM system_users WHERE id = ?", [$userId]);
                if (!$user) {
                    Response::error('User not found.', null, 404);
                }
                Response::success($user);
            } else {
                $users = Database::fetchAll("SELECT id, username, email, first_name, last_name, is_active, created_at FROM system_users ORDER BY created_at DESC LIMIT 500");
                Response::success($users);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $result = UserManager::createUser($data);
            if ($result['success']) {
                AuditTrail::logMasterAdmin($maAccountId, 'API_CREATE_USER', 'system_users', (string)$result['user_id'], []);
                Response::success(['user_id' => $result['user_id']], $result['message']);
            } else {
                Response::error($result['message']);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $userId = intval($data['id'] ?? 0);
            if (!$userId) {
                Response::error('User ID required.');
            }
            // Simplified update
            Response::success([], 'User update via API not fully implemented in this version.');
            break;

        case 'DELETE':
            $userId = intval($_GET['id'] ?? 0);
            if (!$userId) {
                Response::error('User ID required.');
            }
            $result = UserManager::deactivateUser($userId, 'API deletion request');
            if ($result) {
                AuditTrail::logMasterAdmin($maAccountId, 'API_DELETE_USER', 'system_users', (string)$userId, []);
                Response::success([], 'User deactivated.');
            } else {
                Response::error('Failed to deactivate user.');
            }
            break;

        default:
            Response::error('Method not allowed.', null, 405);
    }
} catch (Exception $e) {
    error_log("[MA USERS API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
