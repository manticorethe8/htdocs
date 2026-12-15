<?php
/**
 * Leave Policies
 * Washington Healthcare EMDM
 * Leave type and policy group configuration.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'leave_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$types = Database::fetchAll("SELECT * FROM leave_types WHERE is_active = 1 ORDER BY type_name");
$policies = Database::fetchAll("SELECT * FROM leave_policy_groups WHERE is_active = 1 ORDER BY group_name");

$pageTitle = 'Leave Policies';
$pageDescription = 'Configure leave types and policy groups.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Leave Types</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Type</th><th>Code</th><th>Paid</th><th>Approval</th><th>Gender</th></tr></thead>
          <tbody>
            <?php foreach ($types as $t): ?>
              <tr>
                <td><strong><?php echo Helper::e($t['type_name']); ?></strong></td>
                <td><?php echo Helper::e($t['type_code']); ?></td>
                <td><?php echo $t['is_paid'] ? 'Yes' : 'No'; ?></td>
                <td><?php echo $t['requires_approval'] ? 'Yes' : 'No'; ?></td>
                <td><?php echo ucfirst($t['gender_specific']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Policy Groups</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Group</th><th>Accrual</th><th>Carry Over</th><th>Encashment</th></tr></thead>
          <tbody>
            <?php foreach ($policies as $p): ?>
              <tr>
                <td><strong><?php echo Helper::e($p['group_name']); ?></strong></td>
                <td><?php echo ucfirst($p['accrual_frequency']); ?></td>
                <td><?php echo $p['carry_over_allowed'] ? 'Yes (' . $p['carry_over_max_days'] . ' days)' : 'No'; ?></td>
                <td><?php echo $p['encashment_allowed'] ? 'Yes' : 'No'; ?></td>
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
