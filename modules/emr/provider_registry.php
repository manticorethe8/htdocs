<?php
/**
 * Provider ID Registry
 * Washington Healthcare EMDM
 * All staff with EMR access and current status.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$providers = Database::fetchAll(
    "SELECT e.employee_id, e.first_name, e.father_name, e.email, d.department_name,
            cc.license_type, cc.expiry_date, cc.verification_status
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN clinical_credentials cc ON e.employee_id = cc.employee_id AND cc.is_active = 1
     WHERE e.employment_status = 'active'
     ORDER BY e.first_name"
);

$pageTitle = 'Provider Registry';
$pageDescription = 'EMR provider registry and access status.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Provider Registry</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>Department</th><th>License</th><th>Expiry</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($providers as $p): 
          $expired = $p['expiry_date'] && $p['expiry_date'] < date('Y-m-d');
        ?>
          <tr>
            <td><?php echo Helper::e($p['first_name'] . ' ' . $p['father_name']); ?></td>
            <td><?php echo Helper::e($p['department_name'] ?? 'N/A'); ?></td>
            <td><?php echo Helper::e($p['license_type'] ?? 'N/A'); ?></td>
            <td><?php echo $p['expiry_date'] ? Helper::formatDate($p['expiry_date']) : 'N/A'; ?></td>
            <td><span class="badge <?php echo $expired ? 'badge-danger' : 'badge-success'; ?>"><?php echo $expired ? 'Suspended' : 'Active'; ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
