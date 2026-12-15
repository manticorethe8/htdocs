<?php
/**
 * View User Profile
 * Washington Healthcare EMDM
 * Complete profile, assigned roles, effective permissions, login history, audit trail.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

try {
    $user = Database::fetchOne(
        "SELECT su.*, e.employee_id as linked_employee_id
         FROM system_users su
         LEFT JOIN employees e ON su.employee_id = e.employee_id
         WHERE su.id = ?
         LIMIT 1",
        [$userId]
    );

    if (!$user) {
        header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
        exit;
    }

    $userRoles = RBAC::getUserRoles($userId);
    $effectivePerms = RBAC::getEffectivePermissions($userId);
    $loginHistory = Database::fetchAll(
        "SELECT performed_at, ip_address FROM audit_trail WHERE table_name = 'system_users' AND record_id = ? AND action = 'login' ORDER BY performed_at DESC LIMIT 10",
        [$userId]
    );
    $userAudit = AuditTrail::getRecordHistory('system_users', $userId, 20);
    $isMA = Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [$userId]);
} catch (PDOException $e) {
    error_log("[VIEW USER ERROR] " . $e->getMessage());
    $user = null;
}

$pageTitle = 'View User';
$pageDescription = 'User profile and activity details.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-12">
    <div class="profile-card">
      <div class="profile-card-cover"></div>
      <div class="profile-card-avatar">
        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
      </div>
      <div class="profile-card-body">
        <div class="profile-card-name"><?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?></div>
        <div class="profile-card-role">@<?php echo Helper::e($user['username']); ?></div>
        <div style="margin-top:var(--gap-element);">
          <?php if ($user['is_active']): ?>
            <span class="badge badge-success">Active</span>
          <?php else: ?>
            <span class="badge badge-light">Inactive</span>
          <?php endif; ?>
          <?php if ($isMA): ?>
            <span class="badge badge-danger">Master Admin</span>
          <?php endif; ?>
        </div>
        <div style="margin-top:var(--gap-card);text-align:left;font-size:0.875rem;">
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);">
            <span style="color:var(--text-muted);">Email</span>
            <span><?php echo Helper::e($user['email']); ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);">
            <span style="color:var(--text-muted);">Phone</span>
            <span><?php echo Helper::e($user['phone'] ?? 'N/A'); ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);">
            <span style="color:var(--text-muted);">Created</span>
            <span><?php echo Helper::formatDateTime($user['created_at']); ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);">
            <span style="color:var(--text-muted);">Last Login</span>
            <span><?php echo $user['last_login_at'] ? Helper::timeAgo($user['last_login_at']) : 'Never'; ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;">
            <span style="color:var(--text-muted);">Employee ID</span>
            <span><?php echo Helper::e($user['linked_employee_id'] ?? 'N/A'); ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-8 col-md-12">
    <!-- Assigned Roles -->
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Assigned Roles</h3>
        <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/assign_role.php?user_id='; ?><?php echo $userId; ?>" class="btn btn-sm btn-primary">+ Assign Role</a>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Role</th>
              <th>Module</th>
              <th>Assigned</th>
              <th>Expires</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userRoles as $role): ?>
              <tr>
                <td><?php echo Helper::e($role['role_name']); ?></td>
                <td><?php echo Helper::e($role['module_group'] ?? 'N/A'); ?></td>
                <td><?php echo Helper::formatDateTime($role['assigned_at']); ?></td>
                <td><?php echo $role['expires_at'] ? Helper::formatDateTime($role['expires_at']) : 'Never'; ?></td>
                <td>
                  <?php if ($role['is_active']): ?>
                    <span class="badge badge-success">Active</span>
                  <?php else: ?>
                    <span class="badge badge-light">Revoked</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($userRoles)): ?>
              <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No roles assigned.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Effective Permissions -->
    <div class="card" style="margin-top:var(--gap-section);">
      <div class="card-header">
        <h3 class="card-header-title">Effective Permissions</h3>
      </div>
      <div class="card-body">
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
          <?php foreach ($effectivePerms as $perm): ?>
            <span class="badge badge-secondary"><?php echo Helper::e($perm['permission_code']); ?></span>
          <?php endforeach; ?>
          <?php if (empty($effectivePerms)): ?>
            <span style="color:var(--text-muted);">No permissions.</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Login History -->
    <div class="card" style="margin-top:var(--gap-section);">
      <div class="card-header">
        <h3 class="card-header-title">Recent Login History</h3>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>IP Address</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($loginHistory as $login): ?>
              <tr>
                <td><?php echo Helper::formatDateTime($login['performed_at']); ?></td>
                <td><?php echo Helper::e($login['ip_address'] ?? 'N/A'); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($loginHistory)): ?>
              <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No login history.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Audit Trail -->
    <div class="card" style="margin-top:var(--gap-section);">
      <div class="card-header">
        <h3 class="card-header-title">Audit Trail</h3>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Action</th>
              <th>Table</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userAudit as $audit): ?>
              <tr>
                <td><span class="badge badge-primary"><?php echo Helper::e($audit['action']); ?></span></td>
                <td><?php echo Helper::e($audit['table_name']); ?></td>
                <td><?php echo Helper::timeAgo($audit['performed_at']); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($userAudit)): ?>
              <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No audit records.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
