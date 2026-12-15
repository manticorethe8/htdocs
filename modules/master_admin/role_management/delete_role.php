<?php
/**
 * Delete Role
 * Washington Healthcare EMDM
 * Blocked if users are assigned to the role.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$roleId = intval($_GET['id'] ?? 0);
if (!$roleId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
    exit;
}

$role = Database::fetchOne("SELECT * FROM roles WHERE id = ? LIMIT 1", [$roleId]);
if (!$role || $role['is_system_role']) {
    Toast::error('Cannot delete system roles.');
    header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
    exit;
}

// Check if users are assigned
$userCount = Database::fetchOne(
    "SELECT COUNT(*) as cnt FROM user_role_assignments WHERE role_id = ? AND is_active = 1",
    [$roleId]
)['cnt'] ?? 0;

if ($userCount > 0) {
    Toast::error('Cannot delete role: ' . $userCount . ' user(s) are still assigned. Reassign or remove users first.');
    header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
    exit;
}

try {
    Database::query("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
    Database::query("DELETE FROM roles WHERE id = ?", [$roleId]);

    AuditTrail::logMasterAdmin(
        (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
        'DELETE_ROLE',
        'roles',
        (string)$roleId,
        ['role_code' => $role['role_code']]
    );

    Toast::success('Role deleted successfully.');
} catch (PDOException $e) {
    Toast::error('Failed to delete role.');
}

header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
exit;
