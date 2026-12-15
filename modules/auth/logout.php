<?php
/**
 * Logout Page
 * Washington Healthcare EMDM
 * Destroys all session data and audit logs the action.
 */


require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/AlertEngine.php';
require_once __DIR__ . '/../../core/Helper.php';
require_once __DIR__ . '/../../core/AuditTrail.php';

if (Auth::check()) {
    $userId = Auth::id();
    AuditTrail::log('system_users', $userId, 'logout', null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
}

Auth::logout();
header('Location: ' . BASE_URL . '/modules/auth/login.php');
exit;
