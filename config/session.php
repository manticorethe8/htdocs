<?php
/**
 * Session Configuration and Manager
 * Washington Healthcare EMDM
 * Secure session handling with 30-minute idle timeout.
 */

require_once __DIR__ . '/config.php';

class SessionManager {
    /** @var bool Whether session has been initialized */
    private static bool $initialized = false;

    /** @var int Session idle timeout in seconds */
    private static int $timeoutSeconds = SESSION_TIMEOUT_MINUTES * 60;

    /**
     * Initialize secure session settings and start session.
     *
     * @return void
     */
    public static function init(): void {
        if (self::$initialized) {
            return;
        }

        // Secure session cookie settings
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', APP_ENV === 'production' ? '1' : '0');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', self::$timeoutSeconds);

        session_name('EMDMSESSID');
        session_start();

        // Regenerate session ID periodically to prevent fixation
        if (!isset($_SESSION['created_at'])) {
            $_SESSION['created_at'] = time();
            session_regenerate_id(true);
        } elseif (time() - $_SESSION['created_at'] > 300) {
            // Regenerate every 5 minutes
            $_SESSION['created_at'] = time();
            session_regenerate_id(true);
        }

        // Check idle timeout
        if (isset($_SESSION['last_activity'])) {
            $idleTime = time() - $_SESSION['last_activity'];
            if ($idleTime > self::$timeoutSeconds) {
                self::destroy();
                header('Location: ' . BASE_URL . '/modules/auth/login.php' . '?timeout=1');
                exit;
            }
        }

        $_SESSION['last_activity'] = time();
        self::$initialized = true;
    }

    /**
     * Set a session value.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public static function set(string $key, mixed $value): void {
        $_SESSION[$key] = $value;
    }

    /**
     * Get a session value.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if a session key exists.
     *
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove a session key.
     *
     * @param string $key
     * @return void
     */
    public static function remove(string $key): void {
        unset($_SESSION[$key]);
    }

    /**
     * Destroy the session completely.
     *
     * @return void
     */
    public static function destroy(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Strict',
                ]
            );
        }
        session_destroy();
        self::$initialized = false;
    }

    /**
     * Get current idle time in seconds.
     *
     * @return int
     */
    public static function getIdleTime(): int {
        if (!isset($_SESSION['last_activity'])) {
            return 0;
        }
        return time() - $_SESSION['last_activity'];
    }

    /**
     * Get remaining session time in seconds.
     *
     * @return int
     */
    public static function getRemainingTime(): int {
        $idle = self::getIdleTime();
        return max(0, self::$timeoutSeconds - $idle);
    }
}

// Auto-initialize session
SessionManager::init();
