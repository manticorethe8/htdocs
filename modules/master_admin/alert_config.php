<?php
/**
 * Alert Configuration
 * Washington Healthcare EMDM
 * Alert threshold config editor for each alert type and channel.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

$alertConfigs = [
    ['type' => 'License Expiry Critical', 'threshold' => ALERT_LICENSE_CRITICAL_DAYS, 'unit' => 'days', 'description' => 'License expires within N days'],
    ['type' => 'License Expiry Warning', 'threshold' => ALERT_LICENSE_WARNING_DAYS, 'unit' => 'days', 'description' => 'License expires within N days (warning)'],
    ['type' => 'Contract End Critical', 'threshold' => ALERT_CONTRACT_CRITICAL_DAYS, 'unit' => 'days', 'description' => 'Contract ends within N days'],
    ['type' => 'Contract End Warning', 'threshold' => ALERT_CONTRACT_WARNING_DAYS, 'unit' => 'days', 'description' => 'Contract ends within N days (warning)'],
    ['type' => 'Certification Warning', 'threshold' => ALERT_CERT_WARNING_DAYS, 'unit' => 'days', 'description' => 'Certification expires within N days'],
    ['type' => 'Probation Warning', 'threshold' => ALERT_PROBATION_WARNING_DAYS, 'unit' => 'days', 'description' => 'Probation ends within N days'],
    ['type' => 'TB Screening Overdue', 'threshold' => ALERT_TB_OVERDUE_MONTHS, 'unit' => 'months', 'description' => 'TB screening overdue after N months'],
    ['type' => 'Dormant Account', 'threshold' => ALERT_DORMANT_ACCOUNT_DAYS, 'unit' => 'days', 'description' => 'Privileged account dormant for N days'],
    ['type' => 'Role Expiring', 'threshold' => ALERT_ROLE_EXPIRING_DAYS, 'unit' => 'days', 'description' => 'Role expires within N days'],
    ['type' => 'Permission Expiring', 'threshold' => ALERT_PERM_EXPIRING_DAYS, 'unit' => 'days', 'description' => 'Permission expires within N days'],
];

$pageTitle = 'Alert Configuration';
$pageDescription = 'Configure alert thresholds and notification channels.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Alert Thresholds</h3>
    <span class="badge badge-warning">Edit via config.php in production</span>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Alert Type</th>
          <th>Threshold</th>
          <th>Description</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($alertConfigs as $cfg): ?>
          <tr>
            <td><strong><?php echo Helper::e($cfg['type']); ?></strong></td>
            <td><span class="badge badge-primary"><?php echo $cfg['threshold']; ?> <?php echo Helper::e($cfg['unit']); ?></span></td>
            <td><?php echo Helper::e($cfg['description']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
