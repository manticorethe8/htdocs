<?php
/**
 * User Manager
 * Washington Healthcare EMDM
 * User creation, role assignment, and permission management.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/AuditTrail.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/Helper.php';

class UserManager {
    /**
     * Create a new system user with full workflow.
     *
     * @param array $data User data array
     * @return array ['success'=>bool, 'user_id'=>int|null, 'temp_password'=>string|null, 'message'=>string]
     */
    public static function createUser(array $data): array {
        try {
            Database::beginTransaction();

            $validator = new Validator();
            $rules = [
                'first_name' => 'required|alpha|min:2|max:50',
                'last_name'  => 'required|alpha|min:2|max:50',
                'email'      => 'required|email|max:100',
                'username'   => 'required|alpha_num|min:3|max:50',
                'phone'      => 'phone|max:20',
            ];

            if (!$validator->validate($data, $rules)) {
                Database::rollback();
                return ['success' => false, 'user_id' => null, 'temp_password' => null, 'message' => $validator->firstError()];
            }

            // Check for duplicates
            $existing = Database::fetchOne(
                "SELECT id FROM system_users WHERE username = ? OR email = ? LIMIT 1",
                [$data['username'], $data['email']]
            );
            if ($existing) {
                Database::rollback();
                return ['success' => false, 'user_id' => null, 'temp_password' => null, 'message' => 'Username or email already exists.'];
            }

            $tempPassword = Helper::tempPassword();
            $passwordHash = password_hash($tempPassword, PASSWORD_BCRYPT);

            // Insert user
            Database::query(
                "INSERT INTO system_users 
                 (username, email, password_hash, first_name, last_name, phone, employee_id, is_active, force_change_password, mfa_enabled, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $data['username'],
                    $data['email'],
                    $passwordHash,
                    $data['first_name'],
                    $data['last_name'],
                    $data['phone'] ?? null,
                    $data['employee_id'] ?? null,
                    $data['is_active'] ?? 1,
                    $data['force_change_password'] ?? 1,
                    $data['mfa_enabled'] ?? 0,
                ]
            );

            $userId = (int)Database::lastInsertId();

            // Assign roles if provided
            if (!empty($data['role_ids']) && is_array($data['role_ids'])) {
                foreach ($data['role_ids'] as $roleId) {
                    self::assignRole($userId, (int)$roleId, $data['role_expiry'] ?? null, $data['role_reason'] ?? 'Initial assignment');
                }
            }

            // Grant individual permissions if provided
            if (!empty($data['permission_ids']) && is_array($data['permission_ids'])) {
                foreach ($data['permission_ids'] as $permissionId) {
                    self::grantPermission($userId, (int)$permissionId, $data['perm_expiry'] ?? null, $data['perm_reason'] ?? 'Initial grant');
                }
            }

            // Log user creation
            $createdBy = Auth::id() ?? 1;
            Database::query(
                "INSERT INTO user_creation_log (created_by, created_user_id, temp_password_sent, welcome_email_sent, created_at)
                 VALUES (?, ?, 0, 0, NOW())",
                [$createdBy, $userId]
            );

            AuditTrail::log('system_users', $userId, 'create', null, [
                'username' => $data['username'],
                'email' => $data['email'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
            ]);

            // Send welcome email if toggle is on
            $sendWelcome = ($data['send_welcome_email'] ?? true);
            if ($sendWelcome) {
                $name = $data['first_name'] . ' ' . $data['last_name'];
                Mailer::sendWelcome($data['email'], $name, $data['username'], $tempPassword);
                Database::query(
                    "UPDATE user_creation_log SET temp_password_sent = 1, welcome_email_sent = 1 WHERE created_user_id = ?",
                    [$userId]
                );
            }

            Database::commit();
            return ['success' => true, 'user_id' => $userId, 'temp_password' => $tempPassword, 'message' => 'User created successfully.'];

        } catch (PDOException $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            error_log("[USER MANAGER ERROR] Create user failed: " . $e->getMessage());
            return ['success' => false, 'user_id' => null, 'temp_password' => null, 'message' => 'System error. User creation failed.'];
        }
    }

    /**
     * Assign a role to a user.
     *
     * @param int $userId
     * @param int $roleId
     * @param string|null $expiryDate
     * @param string $reason
     * @return bool
     */
    public static function assignRole(int $userId, int $roleId, ?string $expiryDate = null, string $reason = ''): bool {
        try {
            // Check if already assigned and active
            $existing = Database::fetchOne(
                "SELECT id FROM user_role_assignments WHERE user_id = ? AND role_id = ? AND is_active = 1 LIMIT 1",
                [$userId, $roleId]
            );

            if ($existing) {
                return false;
            }

            $assignedBy = Auth::id() ?? 1;

            Database::query(
                "INSERT INTO user_role_assignments (user_id, role_id, assigned_by, assigned_at, expires_at, is_active)
                 VALUES (?, ?, ?, NOW(), ?, 1)",
                [$userId, $roleId, $assignedBy, $expiryDate]
            );

            // Log to role_grant_log
            Database::query(
                "INSERT INTO role_grant_log (granted_by, user_id, role_id, action, expiry_date, reason, performed_at)
                 VALUES (?, ?, ?, 'granted', ?, ?, NOW())",
                [$assignedBy, $userId, $roleId, $expiryDate, $reason]
            );

            // Notify user
            $user = Database::fetchOne("SELECT email, first_name, last_name FROM system_users WHERE id = ?", [$userId]);
            $role = Database::fetchOne("SELECT role_name FROM roles WHERE id = ?", [$roleId]);
            if ($user && $role) {
                Mailer::sendRoleNotification($user['email'], $user['first_name'] . ' ' . $user['last_name'], $role['role_name'], 'granted');
            }

            RBAC::clearCache();
            return true;
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Assign role failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Revoke a role from a user.
     *
     * @param int $userId
     * @param int $roleId
     * @param string $reason
     * @return bool
     */
    public static function revokeRole(int $userId, int $roleId, string $reason = ''): bool {
        try {
            $revokedBy = Auth::id() ?? 1;

            Database::query(
                "UPDATE user_role_assignments 
                 SET is_active = 0, revocation_reason = ?, revoked_at = NOW()
                 WHERE user_id = ? AND role_id = ? AND is_active = 1",
                [$reason, $userId, $roleId]
            );

            Database::query(
                "INSERT INTO role_grant_log (granted_by, user_id, role_id, action, reason, performed_at)
                 VALUES (?, ?, ?, 'revoked', ?, NOW())",
                [$revokedBy, $userId, $roleId, $reason]
            );

            // Notify user
            $user = Database::fetchOne("SELECT email, first_name, last_name FROM system_users WHERE id = ?", [$userId]);
            $role = Database::fetchOne("SELECT role_name FROM roles WHERE id = ?", [$roleId]);
            if ($user && $role) {
                Mailer::sendRoleNotification($user['email'], $user['first_name'] . ' ' . $user['last_name'], $role['role_name'], 'revoked');
            }

            RBAC::clearCache();
            return true;
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Revoke role failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Grant an individual permission to a user.
     *
     * @param int $userId
     * @param int $permissionId
     * @param string|null $expiryDate
     * @param string $reason
     * @return bool
     */
    public static function grantPermission(int $userId, int $permissionId, ?string $expiryDate = null, string $reason = ''): bool {
        try {
            $grantedBy = Auth::id() ?? 1;

            Database::query(
                "INSERT INTO role_access_grants (user_id, permission_id, granted_by, granted_at, expires_at, reason, is_active)
                 VALUES (?, ?, ?, NOW(), ?, ?, 1)
                 ON DUPLICATE KEY UPDATE is_active = 1, expires_at = VALUES(expires_at), reason = VALUES(reason), granted_at = NOW()",
                [$userId, $permissionId, $grantedBy, $expiryDate, $reason]
            );

            Database::query(
                "INSERT INTO permission_change_log (changed_by, user_id, permission_id, action, reason, performed_at)
                 VALUES (?, ?, ?, 'granted', ?, NOW())",
                [$grantedBy, $userId, $permissionId, $reason]
            );

            RBAC::clearCache();
            return true;
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Grant permission failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Revoke an individual permission from a user.
     *
     * @param int $userId
     * @param int $permissionId
     * @param string $reason
     * @return bool
     */
    public static function revokePermission(int $userId, int $permissionId, string $reason = ''): bool {
        try {
            $revokedBy = Auth::id() ?? 1;

            Database::query(
                "UPDATE role_access_grants SET is_active = 0 WHERE user_id = ? AND permission_id = ?",
                [$userId, $permissionId]
            );

            Database::query(
                "INSERT INTO permission_change_log (changed_by, user_id, permission_id, action, reason, performed_at)
                 VALUES (?, ?, ?, 'revoked', ?, NOW())",
                [$revokedBy, $userId, $permissionId, $reason]
            );

            RBAC::clearCache();
            return true;
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Revoke permission failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get effective permissions for a user (wrapper for RBAC).
     *
     * @param int $userId
     * @return array
     */
    public static function getEffectivePerms(int $userId): array {
        return RBAC::getEffectivePermissions($userId);
    }

    /**
     * Deactivate a user account.
     *
     * @param int $userId
     * @param string $reason
     * @return bool
     */
    public static function deactivateUser(int $userId, string $reason): bool {
        try {
            $user = Database::fetchOne("SELECT * FROM system_users WHERE id = ?", [$userId]);
            if (!$user) {
                return false;
            }

            Database::query(
                "UPDATE system_users SET is_active = 0 WHERE id = ?",
                [$userId]
            );

            // Revoke all active sessions (simplified: just log it)
            AuditTrail::log('system_users', $userId, 'deactivate', ['is_active' => 1], ['is_active' => 0]);

            Mailer::sendDeactivation($user['email'], $user['first_name'] . ' ' . $user['last_name'], $reason);

            return true;
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Deactivate user failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reset user password and email temp password.
     *
     * @param int $userId
     * @return array ['success'=>bool, 'temp_password'=>string|null, 'message'=>string]
     */
    public static function resetPassword(int $userId): array {
        try {
            $user = Database::fetchOne("SELECT email, first_name, last_name FROM system_users WHERE id = ?", [$userId]);
            if (!$user) {
                return ['success' => false, 'temp_password' => null, 'message' => 'User not found.'];
            }

            $tempPassword = Helper::tempPassword();
            $hash = password_hash($tempPassword, PASSWORD_BCRYPT);

            Database::query(
                "UPDATE system_users SET password_hash = ?, force_change_password = 1, password_changed_at = NULL WHERE id = ?",
                [$hash, $userId]
            );

            Mailer::sendPasswordReset($user['email'], $user['first_name'] . ' ' . $user['last_name'], BASE_URL . '/modules/auth/login.php');

            AuditTrail::log('system_users', $userId, 'password_reset', null, null);

            return ['success' => true, 'temp_password' => $tempPassword, 'message' => 'Password reset successfully.'];
        } catch (PDOException $e) {
            error_log("[USER MANAGER ERROR] Reset password failed: " . $e->getMessage());
            return ['success' => false, 'temp_password' => null, 'message' => 'Password reset failed.'];
        }
    }
}
