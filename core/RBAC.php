<?php
/**
 * Role-Based Access Control (RBAC)
 * Washington Healthcare EMDM
 * Permission checks with GOD bypass for Master Admin.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Auth.php';

class RBAC {
    /** @var array Cached permissions per user */
    private static array $permissionCache = [];

    /**
     * Check if the current user has a specific permission.
     * Master Admin always passes (GOD mode).
     *
     * @param string|null $role Role code to check (uses current user if null)
     * @param string $permission Permission code to check
     * @return bool
     */
    public static function hasPermission(?string $role = null, string $permission = ''): bool {
        // Master Admin bypasses all checks
        if (Auth::isMasterAdmin()) {
            return true;
        }

        if (!Auth::check()) {
            return false;
        }

        $userId = Auth::id();
        $cacheKey = $userId . ':' . $permission;

        if (isset(self::$permissionCache[$cacheKey])) {
            return self::$permissionCache[$cacheKey];
        }

        try {
            // Check effective permissions: role_permissions + individual grants
            $hasPerm = Database::fetchOne(
                "SELECT 1 as has_perm FROM (
                    -- From role permissions
                    SELECT rp.permission_id 
                    FROM user_role_assignments ura
                    JOIN role_permissions rp ON ura.role_id = rp.role_id
                    WHERE ura.user_id = ? 
                    AND ura.is_active = 1 
                    AND (ura.expires_at IS NULL OR ura.expires_at > NOW())
                    AND rp.permission_id = (SELECT id FROM permissions WHERE permission_code = ? AND is_active = 1 LIMIT 1)
                    
                    UNION
                    
                    -- From individual access grants
                    SELECT permission_id 
                    FROM role_access_grants
                    WHERE user_id = ? 
                    AND is_active = 1 
                    AND (expires_at IS NULL OR expires_at > NOW())
                    AND permission_id = (SELECT id FROM permissions WHERE permission_code = ? AND is_active = 1 LIMIT 1)
                ) as effective LIMIT 1",
                [$userId, $permission, $userId, $permission]
            );

            $result = ($hasPerm !== null);
            self::$permissionCache[$cacheKey] = $result;
            return $result;

        } catch (PDOException $e) {
            error_log("[RBAC ERROR] Permission check failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if user has any of the given permissions.
     *
     * @param array $permissions Array of permission codes
     * @return bool
     */
    public static function hasAnyPermission(array $permissions): bool {
        foreach ($permissions as $permission) {
            if (self::hasPermission(null, $permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if user has all of the given permissions.
     *
     * @param array $permissions Array of permission codes
     * @return bool
     */
    public static function hasAllPermissions(array $permissions): bool {
        foreach ($permissions as $permission) {
            if (!self::hasPermission(null, $permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get all effective permissions for a user.
     *
     * @param int|null $userId User ID (null = current user)
     * @return array Array of permission codes
     */
    public static function getEffectivePermissions(?int $userId = null): array {
        if ($userId === null) {
            if (!Auth::check()) {
                return [];
            }
            $userId = Auth::id();
        }

        // Master Admin gets all permissions
        $maCheck = Database::fetchOne(
            "SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1",
            [$userId]
        );
        if ($maCheck) {
            $all = Database::fetchAll("SELECT permission_code FROM permissions WHERE is_active = 1");
            return array_column($all, 'permission_code');
        }

        try {
            $perms = Database::fetchAll(
                "SELECT DISTINCT p.permission_code, p.permission_name, p.module_name, p.action
                 FROM (
                    SELECT rp.permission_id 
                    FROM user_role_assignments ura
                    JOIN role_permissions rp ON ura.role_id = rp.role_id
                    WHERE ura.user_id = ? 
                    AND ura.is_active = 1 
                    AND (ura.expires_at IS NULL OR ura.expires_at > NOW())
                    
                    UNION
                    
                    SELECT permission_id 
                    FROM role_access_grants
                    WHERE user_id = ? 
                    AND is_active = 1 
                    AND (expires_at IS NULL OR expires_at > NOW())
                 ) as effective
                 JOIN permissions p ON effective.permission_id = p.id
                 WHERE p.is_active = 1
                 ORDER BY p.module_name, p.permission_code",
                [$userId, $userId]
            );
            return $perms;
        } catch (PDOException $e) {
            error_log("[RBAC ERROR] Failed to get effective permissions: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all roles assigned to a user.
     *
     * @param int|null $userId User ID (null = current user)
     * @return array
     */
    public static function getUserRoles(?int $userId = null): array {
        if ($userId === null) {
            if (!Auth::check()) {
                return [];
            }
            $userId = Auth::id();
        }

        try {
            return Database::fetchAll(
                "SELECT r.id, r.role_code, r.role_name, r.module_group, ura.assigned_at, ura.expires_at, ura.is_active
                 FROM user_role_assignments ura
                 JOIN roles r ON ura.role_id = r.id
                 WHERE ura.user_id = ?
                 ORDER BY ura.assigned_at DESC",
                [$userId]
            );
        } catch (PDOException $e) {
            error_log("[RBAC ERROR] Failed to get user roles: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if a role is a system role.
     *
     * @param int $roleId
     * @return bool
     */
    public static function isSystemRole(int $roleId): bool {
        try {
            $role = Database::fetchOne(
                "SELECT is_system_role FROM roles WHERE id = ? LIMIT 1",
                [$roleId]
            );
            return $role && (bool)$role['is_system_role'];
        } catch (PDOException $e) {
            error_log("[RBAC ERROR] System role check failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all permissions for a specific role.
     *
     * @param int $roleId
     * @return array
     */
    public static function getRolePermissions(int $roleId): array {
        try {
            return Database::fetchAll(
                "SELECT p.id, p.permission_code, p.permission_name, p.module_name, p.action
                 FROM role_permissions rp
                 JOIN permissions p ON rp.permission_id = p.id
                 WHERE rp.role_id = ? AND p.is_active = 1
                 ORDER BY p.module_name, p.permission_code",
                [$roleId]
            );
        } catch (PDOException $e) {
            error_log("[RBAC ERROR] Failed to get role permissions: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Clear the permission cache.
     *
     * @return void
     */
    public static function clearCache(): void {
        self::$permissionCache = [];
    }
}
