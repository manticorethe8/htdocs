<?php
/**
 * Environment Configuration Loader
 * Washington Healthcare EMDM
 * Loads all environment variables and sensitive config securely.
 * No hardcoded credentials anywhere in the codebase.
 */

class Env {
    /** @var array Cached environment variables */
    private static array $cache = [];

    /** @var bool Whether env has been loaded */
    private static bool $loaded = false;

    /**
     * Load environment variables from .env file or server environment.
     * Priority: server env > .env file > default null.
     *
     * @param string $path Absolute path to .env file
     * @return void
     */
    public static function load(string $path = __DIR__ . '/.env'): void {
        if (self::$loaded) {
            return;
        }

        // First, load from .env file if it exists
        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line) || strpos($line, '#') === 0) {
                        continue;
                    }
                    if (strpos($line, '=') === false) {
                        continue;
                    }
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    // Remove surrounding quotes if present
                    if ((strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) ||
                        (strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value) - 1)) {
                        $value = substr($value, 1, -1);
                    }
                    if (!array_key_exists($key, self::$cache)) {
                        self::$cache[$key] = $value;
                    }
                }
            }
        }

        // Server environment variables take priority
        foreach ($_ENV as $key => $value) {
            self::$cache[$key] = $value;
        }
        foreach ($_SERVER as $key => $value) {
            if (!is_array($value) && !array_key_exists($key, self::$cache)) {
                self::$cache[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    /**
     * Get an environment variable value.
     *
     * @param string $key Environment variable name
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed {
        if (!self::$loaded) {
            self::load();
        }
        return self::$cache[$key] ?? $default;
    }

    /**
     * Check if an environment variable exists.
     *
     * @param string $key Environment variable name
     * @return bool
     */
    public static function has(string $key): bool {
        if (!self::$loaded) {
            self::load();
        }
        return array_key_exists($key, self::$cache);
    }

    /**
     * Get database configuration as an array.
     *
     * @return array
     */
    public static function getDatabaseConfig(): array {
        // Local-host defaults — override via .env or server env vars when deploying.
        return [
            'host'     => self::get('DB_HOST', '127.0.0.1'),
            'port'     => self::get('DB_PORT', '3306'),
            'database' => self::get('DB_DATABASE', 'whris'),
            'username' => self::get('DB_USERNAME', 'root'),
            'password' => self::get('DB_PASSWORD', ''),
            'charset'  => self::get('DB_CHARSET', 'utf8mb4'),
            'collation'=> self::get('DB_COLLATION', 'utf8mb4_unicode_ci'),
        ];
    }

    /**
     * Get mail configuration as an array.
     *
     * @return array
     */
    public static function getMailConfig(): array {
        return [
            'host'       => self::get('MAIL_HOST', 'smtp.gmail.com'),
            'port'       => self::get('MAIL_PORT', '587'),
            'username'   => self::get('MAIL_USERNAME', ''),
            'password'   => self::get('MAIL_PASSWORD', ''),
            'encryption' => self::get('MAIL_ENCRYPTION', 'tls'),
            'from_address'=> self::get('MAIL_FROM_ADDRESS', 'noreply@washingtonhealthcare.et'),
            'from_name'  => self::get('MAIL_FROM_NAME', 'Washington Healthcare EMDM'),
        ];
    }

    /**
     * Get application configuration as an array.
     *
     * @return array
     */
    public static function getAppConfig(): array {
        return [
            'env'           => self::get('APP_ENV', 'local'),
            'debug'         => self::get('APP_DEBUG', 'true') === 'true',
            'url'           => self::get('APP_URL', 'http://localhost/htdocs'),
            'timezone'      => self::get('APP_TIMEZONE', 'Africa/Addis_Ababa'),
            'locale'        => self::get('APP_LOCALE', 'en'),
            'name'          => self::get('APP_NAME', 'Washington Healthcare EMDM'),
            'version'       => self::get('APP_VERSION', '5.1.0'),
            'encryption_key'=> self::get('APP_ENCRYPTION_KEY', ''),
        ];
    }
}
