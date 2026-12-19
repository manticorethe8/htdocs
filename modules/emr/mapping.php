<?php
/**
 * EMR Field Mapping
 * Washington Healthcare EMDM
 * Map EMDM fields to target EMR system fields.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'emr_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$mappings = [
    ['emdm' => 'employees.employee_id', 'emr' => 'providers.provider_code', 'transform' => 'direct'],
    ['emdm' => 'employees.first_name', 'emr' => 'providers.first_name', 'transform' => 'direct'],
    ['emdm' => 'employees.father_name', 'emr' => 'providers.last_name', 'transform' => 'direct'],
    ['emdm' => 'employees.email', 'emr' => 'providers.email', 'transform' => 'direct'],
    ['emdm' => 'clinical_credentials.license_number', 'emr' => 'providers.license_id', 'transform' => 'direct'],
    ['emdm' => 'clinical_credentials.expiry_date', 'emr' => 'providers.license_expiry', 'transform' => 'date_format'],
];

$pageTitle = 'EMR Field Mapping';
$pageDescription = 'Configure field mappings between EMDM and EMR.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Field Mappings</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>EMDM Field</th><th>EMR Field</th><th>Transformation</th></tr></thead>
      <tbody>
        <?php foreach ($mappings as $m): ?>
          <tr>
            <td><code><?php echo Helper::e($m['emdm']); ?></code></td>
            <td><code><?php echo Helper::e($m['emr']); ?></code></td>
            <td><span class="badge badge-light"><?php echo Helper::e($m['transform']); ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer">
    <span style="font-size:0.875rem;color:var(--text-muted);">Mappings are configured in the integration layer. This page shows active mappings.</span>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
