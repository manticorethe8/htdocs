<?php
/**
 * Master Admin Permissions API
 * Washington Healthcare EMDM
 * Permission grant, revoke, and matrix toggle API.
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
            $perms = Database::fetchAll("SELECT * FROM permissions WHERE is_active = 1 ORDER BY module_name, permission_code");
            Response::success($perms);
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];

            // Matrix toggle: role_id + permission_id + granted
            if (isset($data['role_id']) && isset($data['permission_id']) && isset($data['granted'])) {
                $roleId = (int)$data['role_id'];
                $permId = (int)$data['permission_id'];
                $granted = (bool)$data['granted'];

                if ($granted) {
                    $existing = Database::fetchOne(
                        "SELECT id FROM role_permissions WHERE role_id = ? AND permission_id = ? LIMIT 1",
                        [$roleId, $permId]
                    );
                    if (!$existing) {
                        Database::query(
                            "INSERT INTO role_permissions (role_id, permission_id, granted_by, granted_at) VALUES (?, ?, ?, NOW())",
                            [$roleId, $permId, Auth::id()]
                        );
                    }
                } else {
                    Database::query(
                        "DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?",
                        [$roleId, $permId]
                    );
                }

                AuditTrail::logMasterAdmin($maAccountId, 'API_PERM_MATRIX_TOGGLE', 'role_permissions', null, [
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                    'granted' => $granted
                ]);
                RBAC::clearCache();
                Response::success([], 'Permission updated.');
                break;
            }

            // Individual user permission grant
            if (!empty($data['user_id']) && !empty($data['permission_id'])) {
                $result = UserManager::grantPermission(
                    (int)$data['user_id'],
                    (int)$data['permission_id'],
                    $data['expiry_date'] ?? null,
                    $data['reason'] ?? 'API grant'
                );
                if ($result) {
                    AuditTrail::logMasterAdmin($maAccountId, 'API_GRANT_PERMISSION', 'role_access_grants', null, $data);
                    Response::success([], 'Permission granted.');
                } else {
                    Response::error('Failed to grant permission.');
                }
                break;
            }

            Response::error('Invalid request. Provide role_id+permission_id+granted or user_id+permission_id.');
            break;

        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            if (!empty($data['user_id']) && !empty($data['permission_id'])) {
                $result = UserManager::revokePermission(
                    (int)$data['user_id'],
                    (int)$data['permission_id'],
                    $data['reason'] ?? 'API revoke'
                );
                if ($result) {
                    AuditTrail::logMasterAdmin($maAccountId, 'API_REVOKE_PERMISSION', 'role_access_grants', null, $data);
                    Response::success([], 'Permission revoked.');
                } else {
                    Response::error('Failed to revoke permission.');
                }
            } else {
                Response::error('user_id and permission_id required.');
            }
            break;

        default:
            Response::error('Method not allowed.', null, 405);
    }
} catch (Exception $e) {
    error_log("[MA PERMISSIONS API ERROR] " . $e->getMessage());
    Response::error('Internal server error.', null, 500);
}
