<?php
/**
 * Authentication Manager
 * Washington Healthcare EMDM
 * Session check, user retrieval, and Master Admin detection.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

class Auth {
    /** @var array|null Cached current user */
    private static ?array $currentUser = null;

    /** @var bool|null Cached master admin status */
    private static ?bool $isMasterAdmin = null;

    /**
     * Check if a user is currently logged in.
     *
     * @return bool
     */
    public static function check(): bool {
        return SessionManager::has('user_id') && SessionManager::get('user_id') > 0;
    }

    /**
     * Get the currently authenticated user record.
     * Caches result for the request lifecycle.
     *
     * @return array|null
     */
    public static function user(): ?array {
        if (self::$currentUser !== null) {
            return self::$currentUser;
        }

        if (!self::check()) {
            return null;
        }

        $userId = SessionManager::get('user_id');
        try {
            $user = Database::fetchOne(
                "SELECT su.*, r.role_code, r.role_name 
                 FROM system_users su 
                 LEFT JOIN user_role_assignments ura ON su.id = ura.user_id AND ura.is_active = 1 
                 LEFT JOIN roles r ON ura.role_id = r.id 
                 WHERE su.id = ? AND su.is_active = 1 
                 LIMIT 1",
                [$userId]
            );

            if ($user) {
                self::$currentUser = $user;
            }
            return self::$currentUser;
        } catch (PDOException $e) {
            error_log("[AUTH ERROR] Failed to retrieve user: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the current user's ID.
     *
     * @return int|null
     */
    public static function id(): ?int {
        return SessionManager::get('user_id') ?: null;
    }

    /**
     * Get the current user's role code.
     *
     * @return string|null
     */
    public static function role(): ?string {
        $user = self::user();
        return $user['role_code'] ?? null;
    }

    /**
     * Check if current user is a Master Admin.
     * GOD level — bypasses all RBAC checks.
     *
     * @return bool
     */
    public static function isMasterAdmin(): bool {
        if (self::$isMasterAdmin !== null) {
            return self::$isMasterAdmin;
        }

        if (!self::check()) {
            self::$isMasterAdmin = false;
            return false;
        }

        $userId = self::id();
        try {
            $ma = Database::fetchOne(
                "SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1",
                [$userId]
            );
            self::$isMasterAdmin = ($ma !== null);
        } catch (PDOException $e) {
            error_log("[AUTH ERROR] Master admin check failed: " . $e->getMessage());
            self::$isMasterAdmin = false;
        }

        return self::$isMasterAdmin;
    }

    /**
     * Log in a user by credentials.
     *
     * @param string $username
     * @param string $password
     * @return array ['success'=>bool, 'message'=>string, 'user'=>array|null, 'requires_mfa'=>bool]
     */
    public static function attempt(string $username, string $password): array {
        try {
            $user = Database::fetchOne(
                "SELECT * FROM system_users WHERE username = ? AND is_active = 1 LIMIT 1",
                [$username]
            );

            if (!$user) {
                return ['success' => false, 'message' => 'Invalid credentials.', 'user' => null, 'requires_mfa' => false];
            }

            // Check if account is locked
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
                return ['success' => false, 'message' => "Account locked. Try again in {$remaining} minutes.", 'user' => null, 'requires_mfa' => false];
            }

            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                self::incrementFailedAttempts($user['id']);
                return ['success' => false, 'message' => 'Invalid credentials.', 'user' => null, 'requires_mfa' => false];
            }

            // Check password expiry
            if ($user['password_changed_at']) {
                $daysSinceChange = (new DateTime())->diff(new DateTime($user['password_changed_at']))->days;
                if ($daysSinceChange > PASSWORD_EXPIRY_DAYS) {
                    SessionManager::set('force_password_change_user_id', $user['id']);
                    return ['success' => false, 'message' => 'Password expired. Please reset your password.', 'user' => $user, 'requires_mfa' => false];
                }
            }

            // Check if Master Admin requires MFA
            $isMA = Database::fetchOne(
                "SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1",
                [$user['id']]
            );

            

            // Successful login
            self::completeLogin($user);
            return ['success' => true, 'message' => 'Login successful.', 'user' => $user, 'requires_mfa' => false];

        } catch (PDOException $e) {
            error_log("[AUTH ERROR] Login attempt failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error. Please try again.', 'user' => null, 'requires_mfa' => false];
        }
    }

    /**
     * Complete login process and set session.
     *
     * @param array $user
     * @return void
     */
    public static function completeLogin(array $user): void {
        SessionManager::set('user_id', $user['id']);
        SessionManager::set('username', $user['username']);
        SessionManager::set('email', $user['email']);
        SessionManager::set('full_name', $user['first_name'] . ' ' . $user['last_name']);
        SessionManager::set('login_time', date('Y-m-d H:i:s'));
        SessionManager::set('ip_address', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        SessionManager::set('user_agent', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');

        // Update last login
        try {
            Database::query(
                "UPDATE system_users SET last_login_at = NOW(), last_login_ip = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?",
                [$_SERVER['REMOTE_ADDR'] ?? null, $user['id']]
            );
        } catch (PDOException $e) {
            error_log("[AUTH ERROR] Failed to update last login: " . $e->getMessage());
        }
    }

    /**
     * Log out the current user.
     *
     * @return void
     */
    public static function logout(): void {
        self::$currentUser = null;
        self::$isMasterAdmin = null;
        SessionManager::destroy();
    }

    /**
     * Increment failed login attempts for a user.
     *
     * @param int $userId
     * @return void
     */
    private static function incrementFailedAttempts(int $userId): void {
        try {
            Database::query(
                "UPDATE system_users SET failed_login_attempts = failed_login_attempts + 1 WHERE id = ?",
                [$userId]
            );

            $user = Database::fetchOne(
                "SELECT failed_login_attempts FROM system_users WHERE id = ?",
                [$userId]
            );

            if ($user && $user['failed_login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $lockUntil = date('Y-m-d H:i:s', strtotime('+' . LOCKOUT_DURATION_MINUTES . ' minutes'));
                Database::query(
                    "UPDATE system_users SET locked_until = ? WHERE id = ?",
                    [$lockUntil, $userId]
                );
            }
        } catch (PDOException $e) {
            error_log("[AUTH ERROR] Failed to increment login attempts: " . $e->getMessage());
        }
    }

    /**
     * Require authentication. Redirect to login if not authenticated.
     *
     * @return void
     */
    public static function requireAuth(): void {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/modules/auth/login.php');
            exit;
        }
    }

    /**
     * Require Master Admin access.
     *
     * @return void
     */
    public static function requireMasterAdmin(): void {
        self::requireAuth();
        if (!self::isMasterAdmin()) {
            header('HTTP/1.1 403 Forbidden');
            exit('Access denied. Master Admin privileges required.');
        }
    }
}
