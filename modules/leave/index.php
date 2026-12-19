<?php
/**
 * Leave Dashboard
 * Washington Healthcare EMDM
 * Pending approvals, recent requests, balance summary.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$role = Auth::role();
$isMA = Auth::isMasterAdmin();
$userId = Auth::id();

$pendingCount = Database::fetchOne("SELECT COUNT(*) as cnt FROM leave_requests WHERE status = 'pending'")['cnt'] ?? 0;
$myPending = Database::fetchOne("SELECT COUNT(*) as cnt FROM leave_requests lr JOIN employees e ON lr.employee_id = e.employee_id WHERE e.system_user_id = ? AND lr.status = 'pending'", [$userId])['cnt'] ?? 0;

$recentRequests = Database::fetchAll(
    "SELECT lr.*, e.first_name, e.father_name, lt.type_name
     FROM leave_requests lr
     JOIN employees e ON lr.employee_id = e.employee_id
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     ORDER BY lr.created_at DESC
     LIMIT 10"
);

$pageTitle = 'Leave Management';
$pageDescription = 'Leave requests and balance management.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Pending Approvals</span><div class="stat-card-icon warning">⏳</div></div>
      <div class="stat-card-value"><?php echo $pendingCount; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">My Pending</span><div class="stat-card-icon secondary">📤</div></div>
      <div class="stat-card-value"><?php echo $myPending; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Quick Action</span><div class="stat-card-icon primary">📅</div></div>
      <div style="margin-top:var(--gap-element);">
        <a href="<?php echo BASE_URL . '/modules/leave/apply.php'; ?>" class="btn btn-primary btn-sm">Apply Leave</a>
        <?php if ($isMA || RBAC::hasPermission($role, 'leave_approve')): ?>
          <a href="<?php echo BASE_URL . '/modules/leave/approve.php'; ?>" class="btn btn-outline-primary btn-sm">Approve</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Recent Leave Requests</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentRequests as $req): ?>
          <tr>
            <td><?php echo Helper::e($req['first_name'] . ' ' . $req['father_name']); ?></td>
            <td><?php echo Helper::e($req['type_name']); ?></td>
            <td><?php echo Helper::formatDate($req['start_date']) . ' - ' . Helper::formatDate($req['end_date']); ?></td>
            <td><?php echo $req['days_requested']; ?></td>
            <td><span class="badge <?php echo $req['status'] === 'approved' ? 'badge-success' : ($req['status'] === 'pending' ? 'badge-warning' : 'badge-light'); ?>"><?php echo ucfirst($req['status']); ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
