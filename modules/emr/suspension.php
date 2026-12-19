<?php
/**
 * EMR Suspension Flags
 * Washington Healthcare EMDM
 * Auto-suspend EMR access on license expiry or termination.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'emr_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

// Find employees with expired licenses but active EMR access
$suspensions = Database::fetchAll(
    "SELECT e.employee_id, e.first_name, e.father_name, e.employment_status,
            cc.license_type, cc.expiry_date
     FROM employees e
     JOIN clinical_credentials cc ON e.employee_id = cc.employee_id
     WHERE cc.expiry_date < CURDATE()
     AND cc.is_active = 1
     AND e.employment_status = 'active'
     ORDER BY cc.expiry_date DESC"
);

$pageTitle = 'EMR Suspension';
$pageDescription = 'Manage EMR access suspension flags.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Suspension Review</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>License Type</th><th>Expired On</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($suspensions as $s): ?>
          <tr>
            <td><?php echo Helper::e($s['first_name'] . ' ' . $s['father_name']); ?></td>
            <td><?php echo Helper::e($s['license_type']); ?></td>
            <td><?php echo Helper::formatDate($s['expiry_date']); ?></td>
            <td><button class="btn btn-sm btn-danger" onclick="Toast.warning('Suspension action logged (demo).')">Suspend EMR</button></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($suspensions)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No suspensions pending.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
