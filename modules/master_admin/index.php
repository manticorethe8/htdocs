<?php
/**
 * Master Admin Dashboard
 * Washington Healthcare EMDM
 * System-wide stats, user counts, recent audit events.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/AuditTrail.php';

Auth::requireMasterAdmin();

$maId = Auth::id();

// System stats
try {
    $totalUsers = Database::fetchOne("SELECT COUNT(*) as cnt FROM system_users")['cnt'] ?? 0;
    $activeUsers = Database::fetchOne("SELECT COUNT(*) as cnt FROM system_users WHERE is_active = 1")['cnt'] ?? 0;
    $totalEmployees = Database::fetchOne("SELECT COUNT(*) as cnt FROM employees")['cnt'] ?? 0;
    $activeEmployees = Database::fetchOne("SELECT COUNT(*) as cnt FROM employees WHERE employment_status = 'active'")['cnt'] ?? 0;

    $usersByRole = Database::fetchAll(
        "SELECT r.role_name, COUNT(ura.user_id) as user_count
         FROM roles r
         LEFT JOIN user_role_assignments ura ON r.id = ura.role_id AND ura.is_active = 1
         GROUP BY r.id, r.role_name
         ORDER BY user_count DESC"
    );

    $recentAudit = Database::fetchAll(
        "SELECT maa.*, su.username, su.first_name, su.last_name
         FROM master_admin_audit maa
         LEFT JOIN system_users su ON maa.master_admin_id = su.id
         ORDER BY maa.performed_at DESC
         LIMIT 10"
    );

    $recentLogins = Database::fetchAll(
        "SELECT su.username, su.first_name, su.last_name, su.last_login_at, su.last_login_ip
         FROM system_users su
         WHERE su.last_login_at IS NOT NULL
         ORDER BY su.last_login_at DESC
         LIMIT 10"
    );

    $alertCounts = AlertEngine::getAlertCounts();
} catch (PDOException $e) {
    error_log("[MA DASHBOARD ERROR] " . $e->getMessage());
    $totalUsers = $activeUsers = $totalEmployees = $activeEmployees = 0;
    $usersByRole = $recentAudit = $recentLogins = [];
    $alertCounts = ['critical' => 0, 'warning' => 0, 'workforce' => 0, 'security' => 0, 'info' => 0];
}

$pageTitle = 'Master Admin Dashboard';
$pageDescription = 'System-wide overview and administration panel.';

ob_start();
?>

<div class="row">
  <!-- Stat Cards -->
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Total Users</span>
        <div class="stat-card-icon primary">👤</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($totalUsers); ?></div>
      <div class="stat-card-trend up"><?php echo number_format($activeUsers); ?> active</div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Employees</span>
        <div class="stat-card-icon secondary">🏥</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($totalEmployees); ?></div>
      <div class="stat-card-trend up"><?php echo number_format($activeEmployees); ?> active</div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Critical Alerts</span>
        <div class="stat-card-icon danger">🔴</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($alertCounts['critical']); ?></div>
      <div class="stat-card-trend <?php echo $alertCounts['critical'] > 0 ? 'down' : 'up'; ?>"><?php echo number_format($alertCounts['warning']); ?> warnings</div>
    </div>
  </div>

  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Security Alerts</span>
        <div class="stat-card-icon warning">🔒</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($alertCounts['security']); ?></div>
      <div class="stat-card-trend up">System monitored</div>
    </div>
  </div>
</div>

<div class="row" style="margin-top: var(--gap-section);">
  <!-- Users by Role -->
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Users by Role</h3>
      </div>
      <div class="card-body">
        <table class="data-table">
          <thead>
            <tr>
              <th>Role</th>
              <th class="text-right">Users</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($usersByRole as $role): ?>
              <tr>
                <td><?php echo Helper::e($role['role_name']); ?></td>
                <td class="text-right" style="text-align:right;"><?php echo number_format($role['user_count']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent MA Audit -->
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Recent Master Admin Activity</h3>
        <a href="<?php echo BASE_URL . '/modules/master_admin/audit_full.php'; ?>" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Admin</th>
              <th>Action</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentAudit as $audit): ?>
              <tr>
                <td><?php echo Helper::e(($audit['first_name'] ?? '') . ' ' . ($audit['last_name'] ?? '')); ?></td>
                <td><span class="badge badge-primary"><?php echo Helper::e($audit['action']); ?></span></td>
                <td><?php echo Helper::timeAgo($audit['performed_at']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row" style="margin-top: var(--gap-section);">
  <!-- Recent Logins -->
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Recent Logins</h3>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Username</th>
              <th>IP Address</th>
              <th>Login Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentLogins as $login): ?>
              <tr>
                <td><?php echo Helper::e(($login['first_name'] ?? '') . ' ' . ($login['last_name'] ?? '')); ?></td>
                <td><?php echo Helper::e($login['username']); ?></td>
                <td><?php echo Helper::e($login['last_login_ip'] ?? 'N/A'); ?></td>
                <td><?php echo Helper::timeAgo($login['last_login_at']); ?></td>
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
