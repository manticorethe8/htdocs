<?php
/**
 * System Health Panel
 * Washington Healthcare EMDM
 * Server uptime, DB size, disk space, PHP version, error log count.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

// Gather system metrics
$metrics = [];

// PHP version
$metrics['php_version'] = PHP_VERSION;

// Server uptime (Linux only)
$uptime = 'N/A';
if (function_exists('shell_exec') && is_readable('/proc/uptime')) {
    $uptimeSeconds = (float)shell_exec('cut -d " " -f1 /proc/uptime');
    $days = floor($uptimeSeconds / 86400);
    $hours = floor(($uptimeSeconds % 86400) / 3600);
    $minutes = floor(($uptimeSeconds % 3600) / 60);
    $uptime = "{$days}d {$hours}h {$minutes}m";
}
$metrics['uptime'] = $uptime;

// DB size
try {
    $dbSize = Database::fetchOne(
        "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
         FROM information_schema.tables
         WHERE table_schema = DATABASE()"
    );
    $metrics['db_size_mb'] = $dbSize['size_mb'] ?? 0;
} catch (PDOException $e) {
    $metrics['db_size_mb'] = 0;
}

// Disk space
$diskTotal = disk_total_space(BASE_PATH);
$diskFree = disk_free_space(BASE_PATH);
$metrics['disk_total_gb'] = round($diskTotal / 1024 / 1024 / 1024, 2);
$metrics['disk_free_gb'] = round($diskFree / 1024 / 1024 / 1024, 2);
$metrics['disk_used_pct'] = $diskTotal > 0 ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1) : 0;

// Error log count
$errorLogPath = LOGS_PATH . '/error/php_errors.log';
$metrics['error_log_count'] = file_exists($errorLogPath) ? count(array_filter(file($errorLogPath), fn($l) => strpos($l, '[') === 0)) : 0;

// Memory usage
$metrics['memory_usage_mb'] = round(memory_get_usage(true) / 1024 / 1024, 2);
$metrics['memory_peak_mb'] = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

// Table counts
try {
    $tableCounts = Database::fetchAll(
        "SELECT table_name, table_rows
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
         ORDER BY table_rows DESC
         LIMIT 20"
    );
} catch (PDOException $e) {
    $tableCounts = [];
}

$pageTitle = 'System Health';
$pageDescription = 'Server status, database metrics, and system diagnostics.';

ob_start();
?>

<div class="row">
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">PHP Version</span>
        <div class="stat-card-icon primary">🐘</div>
      </div>
      <div class="stat-card-value"><?php echo Helper::e($metrics['php_version']); ?></div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Server Uptime</span>
        <div class="stat-card-icon secondary">⏱️</div>
      </div>
      <div class="stat-card-value"><?php echo Helper::e($metrics['uptime']); ?></div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">DB Size</span>
        <div class="stat-card-icon accent">🗄️</div>
      </div>
      <div class="stat-card-value"><?php echo $metrics['db_size_mb']; ?> <small style="font-size:0.875rem;color:var(--text-muted);">MB</small></div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Disk Used</span>
        <div class="stat-card-icon warning">💾</div>
      </div>
      <div class="stat-card-value"><?php echo $metrics['disk_used_pct']; ?>%</div>
      <div class="stat-card-trend <?php echo $metrics['disk_used_pct'] > 85 ? 'down' : 'up'; ?>">
        <?php echo $metrics['disk_free_gb']; ?> GB free
      </div>
    </div>
  </div>
</div>

<div class="row" style="margin-top: var(--gap-section);">
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Memory Usage</h3>
      </div>
      <div class="card-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Current Usage</label>
            <div class="form-control" style="background:var(--bg-light);"><?php echo $metrics['memory_usage_mb']; ?> MB</div>
          </div>
          <div class="form-group">
            <label class="form-label">Peak Usage</label>
            <div class="form-control" style="background:var(--bg-light);"><?php echo $metrics['memory_peak_mb']; ?> MB</div>
          </div>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top: var(--gap-section);">
      <div class="card-header">
        <h3 class="card-header-title">Error Log Summary</h3>
      </div>
      <div class="card-body">
        <p>PHP error log entries: <strong><?php echo number_format($metrics['error_log_count']); ?></strong></p>
        <p>Log path: <code><?php echo Helper::e($errorLogPath); ?></code></p>
        <?php if ($metrics['error_log_count'] > 100): ?>
          <div class="inline-alert warning" style="margin-top:var(--gap-element);">High error log volume detected. Review recommended.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Table Row Counts</h3>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Table</th>
              <th class="text-right">Rows</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tableCounts as $table): ?>
              <tr>
                <td><?php echo Helper::e($table['table_name']); ?></td>
                <td class="text-right" style="text-align:right;"><?php echo number_format($table['table_rows']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
