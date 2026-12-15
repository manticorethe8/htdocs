<?php
/**
 * Reset User Password
 * Washington Healthcare EMDM
 * Generate new temp password and email it to user.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$result = UserManager::resetPassword($userId);

if ($result['success']) {
    AuditTrail::logMasterAdmin(
        (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
        'RESET_PASSWORD',
        'system_users',
        (string)$userId,
        []
    );
    Toast::success('Password reset. New temp password: ' . $result['temp_password']);
} else {
    Toast::error($result['message']);
}

header('Location: ' . BASE_URL . '/modules/master_admin/user_management/view_user.php?id=' . $userId);
exit;
