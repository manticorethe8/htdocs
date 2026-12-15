<?php
/**
 * Leave Reports
 * Washington Healthcare EMDM
 * Utilization, balance summary, trend analysis.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'leave_view')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$year = intval($_GET['year'] ?? date('Y'));

$utilization = Database::fetchAll(
    "SELECT lt.type_name, COUNT(lr.id) as request_count, SUM(lr.days_requested) as total_days
     FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE YEAR(lr.created_at) = ? AND lr.status = 'approved'
     GROUP BY lt.id, lt.type_name
     ORDER BY total_days DESC",
    [$year]
);

$monthlyTrend = Database::fetchAll(
    "SELECT MONTH(created_at) as month, COUNT(*) as count, SUM(days_requested) as days
     FROM leave_requests
     WHERE YEAR(created_at) = ? AND status = 'approved'
     GROUP BY MONTH(created_at)
     ORDER BY month",
    [$year]
);

$pageTitle = 'Leave Reports';
$pageDescription = 'Leave utilization and trend analysis.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Leave Utilization — <?php echo $year; ?></h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Leave Type</th><th>Requests</th><th>Total Days</th></tr></thead>
          <tbody>
            <?php foreach ($utilization as $u): ?>
              <tr>
                <td><?php echo Helper::e($u['type_name']); ?></td>
                <td><?php echo number_format($u['request_count']); ?></td>
                <td><?php echo number_format($u['total_days'], 1); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Monthly Trend</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Month</th><th>Requests</th><th>Days</th></tr></thead>
          <tbody>
            <?php foreach ($monthlyTrend as $m): ?>
              <tr>
                <td><?php echo date('F', mktime(0,0,0,$m['month'],1)); ?></td>
                <td><?php echo number_format($m['count']); ?></td>
                <td><?php echo number_format($m['days'], 1); ?></td>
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
