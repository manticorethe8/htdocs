<?php
/**
 * My Certifications (Self Service)
 * Washington Healthcare EMDM
 * Own certs and licenses with expiry countdown.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$user = Auth::user();
$employeeId = $user['employee_id'] ?? '';

if (!$employeeId) {
    Toast::error('No employee record linked.');
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$certs = Database::fetchAll(
    "SELECT cc.*, DATEDIFF(cc.expiry_date, CURDATE()) as days_remaining
     FROM clinical_credentials cc
     WHERE cc.employee_id = ? AND cc.is_active = 1
     ORDER BY cc.expiry_date ASC",
    [$employeeId]
);

$pageTitle = 'My Certifications';
$pageDescription = 'Your licenses and certifications.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">My Licenses & Certifications</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>Type</th><th>Number</th><th>Issuing Body</th><th>Expiry</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($certs as $c): 
          $days = $c['days_remaining'];
          $statusClass = $days < 0 ? 'badge-danger' : ($days <= 30 ? 'badge-warning' : 'badge-success');
          $statusText = $days < 0 ? 'Expired' : ($days <= 30 ? 'Expiring Soon' : 'Valid');
        ?>
          <tr>
            <td><?php echo Helper::e($c['license_type']); ?></td>
            <td><?php echo Helper::e($c['license_number']); ?></td>
            <td><?php echo Helper::e($c['issuing_body']); ?></td>
            <td><?php echo Helper::formatDate($c['expiry_date']); ?> (<?php echo $days; ?> days)</td>
            <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($certs)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No certifications found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
