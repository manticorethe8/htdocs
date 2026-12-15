<?php


require_once __DIR__ . '/env.php';

// Load environment variables
Env::load(__DIR__ . '/.env');
require_once __DIR__ . '/autoload.php';

// Application constants
define('APP_NAME', Env::get('APP_NAME', 'Washington Healthcare EMDM'));
define('APP_VERSION', Env::get('APP_VERSION', '1.0.0'));
// Local-host defaults — override via .env or server env vars when deploying.
define('APP_ENV', Env::get('APP_ENV', 'local'));
define('APP_DEBUG', Env::get('APP_DEBUG', 'true') === 'true');
define('APP_URL', Env::get('APP_URL', 'http://localhost/htdocs'));
define('APP_TIMEZONE', Env::get('APP_TIMEZONE', 'Africa/Addis_Ababa'));

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Base paths
define('BASE_PATH', dirname(__DIR__));
define('CONFIG_PATH', BASE_PATH . '/config');
define('CORE_PATH', BASE_PATH . '/core');
define('MODULES_PATH', BASE_PATH . '/modules');
define('API_PATH', BASE_PATH . '/api');
define('ASSETS_PATH', BASE_PATH . '/assets');
define('LAYOUTS_PATH', BASE_PATH . '/layouts');
define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('EXPORTS_PATH', BASE_PATH . '/exports');
define('LOGS_PATH', BASE_PATH . '/logs');
define('DATABASE_PATH', BASE_PATH . '/database');
define('DOCS_PATH', BASE_PATH . '/docs');

// URL paths
define('BASE_URL', rtrim(APP_URL, '/'));
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// Security settings
define('SESSION_TIMEOUT_MINUTES', 30);
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 3);
define('LOCKOUT_DURATION_MINUTES', 30);
define('PASSWORD_EXPIRY_DAYS', 90);
define('PASSWORD_HISTORY_COUNT', 10);
define('TOKEN_EXPIRY_HOURS', 1);

// Pagination defaults
define('DEFAULT_PAGE_SIZE', 25);
define('MAX_PAGE_SIZE', 500);

// File upload limits
define('MAX_UPLOAD_SIZE_MB', 10);
define('MAX_UPLOAD_SIZE_BYTES', MAX_UPLOAD_SIZE_MB * 1024 * 1024);
define('ALLOWED_UPLOAD_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx']);
define('ALLOWED_UPLOAD_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
]);

// Employee ID format
define('EMPLOYEE_ID_FORMAT', 'firstname_lastname');

// Alert thresholds (days)
define('ALERT_LICENSE_CRITICAL_DAYS', 30);
define('ALERT_LICENSE_WARNING_DAYS', 90);
define('ALERT_CONTRACT_CRITICAL_DAYS', 30);
define('ALERT_CONTRACT_WARNING_DAYS', 90);
define('ALERT_CERT_WARNING_DAYS', 60);
define('ALERT_PROBATION_WARNING_DAYS', 14);
define('ALERT_TB_OVERDUE_MONTHS', 12);
define('ALERT_DORMANT_ACCOUNT_DAYS', 90);
define('ALERT_ROLE_EXPIRING_DAYS', 7);
define('ALERT_PERM_EXPIRING_DAYS', 3);

// EMR integration settings
define('EMR_SYNC_BATCH_SIZE', 100);
define('EMR_MAX_RETRY_COUNT', 5);

// Error reporting (environment-aware)
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOGS_PATH . '/error/php_errors.log');
}

// Ensure log directories exist
$logDirs = ['audit', 'error', 'sync'];
foreach ($logDirs as $dir) {
    $path = LOGS_PATH . '/' . $dir;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

// Load core helpers
require_once CORE_PATH . '/Toast.php';
