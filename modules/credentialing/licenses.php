<?php
/**
 * License Registry
 * Washington Healthcare EMDM
 * Color-coded license list with expiry tracking.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$licenses = Database::fetchAll(
    "SELECT cc.*, e.first_name, e.father_name,
            DATEDIFF(cc.expiry_date, CURDATE()) as days_remaining
     FROM clinical_credentials cc
     JOIN employees e ON cc.employee_id = e.employee_id
     WHERE cc.is_active = 1
     ORDER BY cc.expiry_date ASC"
);

$pageTitle = 'License Registry';
$pageDescription = 'Clinical license management.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Licenses</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>Type</th><th>Number</th><th>Issuing Body</th><th>Expiry</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($licenses as $lic): 
          $days = $lic['days_remaining'];
          $statusClass = $days < 0 ? 'badge-danger' : ($days <= 30 ? 'badge-warning' : ($days <= 90 ? 'badge-secondary' : 'badge-success'));
          $statusText = $days < 0 ? 'Expired' : ($days <= 30 ? 'Critical' : ($days <= 90 ? 'Warning' : 'Valid'));
        ?>
          <tr>
            <td><?php echo Helper::e($lic['first_name'] . ' ' . $lic['father_name']); ?></td>
            <td><?php echo Helper::e($lic['license_type']); ?></td>
            <td><?php echo Helper::e($lic['license_number']); ?></td>
            <td><?php echo Helper::e($lic['issuing_body']); ?></td>
            <td><?php echo Helper::formatDate($lic['expiry_date']); ?> (<?php echo $days; ?>d)</td>
            <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
