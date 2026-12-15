<?php
/**
 * EMR Sync
 * Washington Healthcare EMDM
 * Manual sync trigger, progress, error log, retry.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'emr_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$syncLog = Database::fetchAll(
    "SELECT * FROM emr_sync_log ORDER BY attempted_at DESC LIMIT 50"
);

$pageTitle = 'EMR Sync';
$pageDescription = 'Synchronize data with the EMR system.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Sync Log</h3>
    <button class="btn btn-primary" onclick="Toast.success('Sync triggered (demo mode).')">Trigger Sync</button>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Type</th><th>Record</th><th>Status</th><th>Attempted</th><th>Error</th></tr>
      </thead>
      <tbody>
        <?php foreach ($syncLog as $log): ?>
          <tr>
            <td><?php echo Helper::e($log['sync_type']); ?></td>
            <td><?php echo Helper::e($log['record_type'] . ':' . $log['record_id']); ?></td>
            <td><span class="badge <?php echo $log['status'] === 'success' ? 'badge-success' : ($log['status'] === 'failed' ? 'badge-danger' : 'badge-warning'); ?>"><?php echo ucfirst($log['status']); ?></span></td>
            <td><?php echo Helper::timeAgo($log['attempted_at']); ?></td>
            <td><?php echo Helper::e(Helper::truncate($log['error_message'] ?? '', 40)); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($syncLog)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No sync records.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
