<?php
/**
 * Master Admin Roles API
 * Washington Healthcare EMDM
 * Role CRUD and assignment API.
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
            $roleId = intval($_GET['id'] ?? 0);
            if ($roleId) {
                $role = Database::fetchOne("SELECT * FROM roles WHERE id = ?", [$roleId]);
                if (!$role) Response::error('Role not found.', null, 404);
                $role['permissions'] = RBAC::getRolePermissions($roleId);
                Response::success($role);
            } else {
                $roles = Database::fetchAll("SELECT * FROM roles ORDER BY role_name");
                Response::success($roles);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            if (!empty($data['user_id']) && !empty($data['role_id'])) {
                // Assign role
                $result = UserManager::assignRole(
                    (int)$data['user_id'],
                    (int)$data['role_id'],
                    $data['expiry_date'] ?? null,
                    $data['reason'] ?? 'API assignment'
                );
                if ($result) {
                    AuditTrail::logMasterAdmin($maAccountId, 'API_ASSIGN_ROLE', 'user_role_assignments', null, $data);
                    Response::success([], 'Role assigned.');
                } else {
                    Response::error('Failed to assign role.');
                }
            } else {
                Response::error('user_id and role_id required.');
            }
            break;

        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            if (!empty($data['user_id']) && !empty($data['role_id'])) {
                $result = UserManager::revokeRole(
                    (int)$data['user_id'],
                    (int)$data['role_id'],
                    $data['reason'] ?? 'API revocation'
                );
                if ($result) {
                    AuditTrail::logMasterAdmin($maAccountId, 'API_REVOKE_ROLE', 'user_role_assignments', null, $data);
                    Response::success([], 'Role revoked.');
                } else {
                    Response::error('Failed to revoke role.');
                }
            } else {
                Response::error('user_id and role_id required.');
            }
            break;

        default:
            Response::error('Method not allowed.', null, 405);
    }
} catch (Exception $e) {
    error_log("[MA ROLES API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
