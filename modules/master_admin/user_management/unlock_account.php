<?php
/**
 * Unlock User Account
 * Washington Healthcare EMDM
 * Clears failed attempts and lock status.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

try {
    Database::query(
        "UPDATE system_users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?",
        [$userId]
    );

    AuditTrail::logMasterAdmin(
        (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
        'UNLOCK_ACCOUNT',
        'system_users',
        (string)$userId,
        []
    );

    Toast::success('Account unlocked successfully.');
} catch (PDOException $e) {
    Toast::error('Failed to unlock account.');
}

header('Location: ' . BASE_URL . '/modules/master_admin/user_management/view_user.php?id=' . $userId);
exit;
