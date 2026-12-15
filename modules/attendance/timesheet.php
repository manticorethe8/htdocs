<?php
/**
 * Timesheet
 * Washington Healthcare EMDM
 * Weekly grid per employee with clock in/out and hours.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$employeeId = $_GET['employee_id'] ?? '';
$weekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));

if (!$employeeId) {
    // Default to current user if employee
    $user = Auth::user();
    if ($user['employee_id']) {
        $employeeId = $user['employee_id'];
    }
}

$weekDates = [];
for ($i = 0; $i < 7; $i++) {
    $weekDates[] = date('Y-m-d', strtotime($weekStart . " +{$i} days"));
}

$logs = [];
if ($employeeId) {
    $logs = Database::fetchAll(
        "SELECT * FROM attendance_logs WHERE employee_id = ? AND log_date BETWEEN ? AND ? ORDER BY log_date",
        [$employeeId, $weekDates[0], $weekDates[6]]
    );
}

$logMap = [];
foreach ($logs as $log) {
    $logMap[$log['log_date']] = $log;
}

$pageTitle = 'Timesheet';
$pageDescription = 'Weekly attendance records.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Timesheet</h3>
    <div class="card-header-actions">
      <form method="GET" class="d-flex gap-sm">
        <input type="date" name="week_start" class="form-control" value="<?php echo $weekStart; ?>">
        <?php if (Auth::isMasterAdmin() || RBAC::hasPermission(Auth::role(), 'attendance_view')): ?>
          <input type="text" name="employee_id" class="form-control" placeholder="Employee ID" value="<?php echo Helper::e($employeeId); ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Load</button>
      </form>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Clock In</th>
          <th>Clock Out</th>
          <th>Hours</th>
          <th>OT Hours</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($weekDates as $date): 
          $log = $logMap[$date] ?? null;
        ?>
          <tr>
            <td><?php echo Helper::formatDate($date) . ' (' . date('D', strtotime($date)) . ')'; ?></td>
            <td><?php echo $log ? $log['clock_in'] : '-'; ?></td>
            <td><?php echo $log ? $log['clock_out'] : '-'; ?></td>
            <td><?php echo $log ? $log['hours_worked'] : '-'; ?></td>
            <td><?php echo $log ? $log['overtime_hours'] : '-'; ?></td>
            <td>
              <?php if ($log): ?>
                <span class="badge <?php echo $log['status'] === 'present' ? 'badge-success' : ($log['status'] === 'late' ? 'badge-warning' : 'badge-light'); ?>"><?php echo ucfirst($log['status']); ?></span>
              <?php else: ?>
                <span class="badge badge-light">No record</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
