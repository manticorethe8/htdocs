<?php
/**
 * Impersonate User
 * Washington Healthcare EMDM
 * Log in as another user with full audit trail.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$maUserId = Auth::id();
$targetUserId = intval($_GET['id'] ?? 0);

if (!$targetUserId || $targetUserId === $maUserId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

try {
    $targetUser = Database::fetchOne("SELECT * FROM system_users WHERE id = ? LIMIT 1", [$targetUserId]);
    if (!$targetUser) {
        header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
        exit;
    }

    $maAccount = Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [$maUserId]);

    // Log impersonation start
    Database::query(
        "INSERT INTO impersonation_log (master_admin_id, impersonated_user_id, reason, ip_address, started_at)
         VALUES (?, ?, ?, ?, NOW())",
        [$maAccount['id'], $targetUserId, 'Master Admin impersonation', $_SERVER['REMOTE_ADDR'] ?? null]
    );
    $impersonationId = Database::lastInsertId();

    // Store original session
    SessionManager::set('impersonation_original_user_id', $maUserId);
    SessionManager::set('impersonation_id', $impersonationId);
    SessionManager::set('impersonation_target_user_id', $targetUserId);

    // Switch to target user
    Auth::completeLogin($targetUser);

    AuditTrail::logMasterAdmin(
        (int)$maAccount['id'],
        'IMPERSONATE_START',
        'system_users',
        (string)$targetUserId,
        ['impersonation_id' => $impersonationId]
    );

    Toast::warning('You are now impersonating ' . $targetUser['username'] . '. Be careful.');
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
} catch (PDOException $e) {
    error_log("[IMPERSONATE ERROR] " . $e->getMessage());
    Toast::error('Impersonation failed.');
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}
