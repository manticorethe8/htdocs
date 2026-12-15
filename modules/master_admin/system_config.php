<?php
/**
 * System Configuration
 * Washington Healthcare EMDM
 * Key-value settings editor for system parameters.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

// In a real system, these would be stored in a settings table.
// For now, we display environment config in read-only with notes.
$configs = [
    ['key' => 'APP_NAME', 'value' => APP_NAME, 'description' => 'Application display name'],
    ['key' => 'APP_VERSION', 'value' => APP_VERSION, 'description' => 'Current version'],
    ['key' => 'APP_ENV', 'value' => APP_ENV, 'description' => 'Environment mode'],
    ['key' => 'APP_URL', 'value' => APP_URL, 'description' => 'Base application URL'],
    ['key' => 'APP_TIMEZONE', 'value' => APP_TIMEZONE, 'description' => 'Default timezone'],
    ['key' => 'SESSION_TIMEOUT_MINUTES', 'value' => SESSION_TIMEOUT_MINUTES, 'description' => 'Session idle timeout'],
    ['key' => 'PASSWORD_MIN_LENGTH', 'value' => PASSWORD_MIN_LENGTH, 'description' => 'Minimum password length'],
    ['key' => 'MAX_LOGIN_ATTEMPTS', 'value' => MAX_LOGIN_ATTEMPTS, 'description' => 'Failed attempts before lockout'],
    ['key' => 'LOCKOUT_DURATION_MINUTES', 'value' => LOCKOUT_DURATION_MINUTES, 'description' => 'Account lockout duration'],
    ['key' => 'PASSWORD_EXPIRY_DAYS', 'value' => PASSWORD_EXPIRY_DAYS, 'description' => 'Password expiration period'],
    ['key' => 'DEFAULT_PAGE_SIZE', 'value' => DEFAULT_PAGE_SIZE, 'description' => 'Default pagination size'],
    ['key' => 'MAX_UPLOAD_SIZE_MB', 'value' => MAX_UPLOAD_SIZE_MB, 'description' => 'Max file upload size'],
];

$pageTitle = 'System Configuration';
$pageDescription = 'View and manage system settings.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">System Settings</h3>
    <span class="badge badge-warning">Edit via .env file in production</span>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Setting</th>
          <th>Value</th>
          <th>Description</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($configs as $cfg): ?>
          <tr>
            <td><code><?php echo Helper::e($cfg['key']); ?></code></td>
            <td><strong><?php echo Helper::e((string)$cfg['value']); ?></strong></td>
            <td><?php echo Helper::e($cfg['description']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
