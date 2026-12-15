<?php
/**
 * Module Control
 * Washington Healthcare EMDM
 * Module on/off toggle per role.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

$modules = [
    'employee' => 'Employee Master',
    'payroll' => 'Payroll',
    'attendance' => 'Attendance',
    'leave' => 'Leave',
    'performance' => 'Performance',
    'recruitment' => 'Recruitment',
    'training' => 'Training',
    'credentialing' => 'Credentialing',
    'compliance' => 'Compliance',
    'emr' => 'EMR Integration',
    'access_management' => 'Access Management',
    'alerts' => 'Alerts',
];

$roles = Database::fetchAll("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

// In production, module toggles would be stored in a table.
// This is a UI placeholder showing the concept.

$pageTitle = 'Module Control';
$pageDescription = 'Enable or disable modules per role.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Module Access by Role</h3>
  </div>
  <div class="card-body" style="overflow-x:auto;">
    <table class="data-table" style="min-width:800px;">
      <thead>
        <tr>
          <th style="position:sticky;left:0;background:var(--white);z-index:10;">Module</th>
          <?php foreach ($roles as $role): ?>
            <th style="text-align:center;"><?php echo Helper::e($role['role_name']); ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($modules as $moduleCode => $moduleName): ?>
          <tr>
            <td style="position:sticky;left:0;background:var(--white);z-index:10;font-weight:500;"><?php echo Helper::e($moduleName); ?></td>
            <?php foreach ($roles as $role): ?>
              <td style="text-align:center;">
                <input type="checkbox" checked style="width:18px;height:18px;cursor:pointer;" title="Toggle <?php echo Helper::e($moduleName); ?> for <?php echo Helper::e($role['role_name']); ?>">
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer">
    <span style="font-size:0.875rem;color:var(--text-muted);">Note: Full module control requires database-backed settings. This page shows the intended UI.</span>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
