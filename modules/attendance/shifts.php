<?php
/**
 * Shift Management
 * Washington Healthcare EMDM
 * Shift definition CRUD and employee assignment.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'attendance_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$shifts = Database::fetchAll("SELECT * FROM shift_groups WHERE is_active = 1 ORDER BY start_time");

$pageTitle = 'Shift Management';
$pageDescription = 'Define and manage work shifts.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Shift Definitions</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Shift</th><th>Code</th><th>Start</th><th>End</th><th>Break</th><th>Hours</th><th>Overnight</th></tr>
      </thead>
      <tbody>
        <?php foreach ($shifts as $s): ?>
          <tr>
            <td><strong><?php echo Helper::e($s['shift_name']); ?></strong></td>
            <td><?php echo Helper::e($s['shift_code']); ?></td>
            <td><?php echo $s['start_time']; ?></td>
            <td><?php echo $s['end_time']; ?></td>
            <td><?php echo $s['break_duration_minutes']; ?> min</td>
            <td><?php echo $s['standard_hours']; ?></td>
            <td><?php echo $s['is_overnight'] ? 'Yes' : 'No'; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
