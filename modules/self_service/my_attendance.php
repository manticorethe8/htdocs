<?php
/**
 * My Attendance (Self Service)
 * Washington Healthcare EMDM
 * Own timesheet and shift schedule.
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

$weekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
$weekDates = [];
for ($i = 0; $i < 7; $i++) {
    $weekDates[] = date('Y-m-d', strtotime($weekStart . " +{$i} days"));
}

$logs = Database::fetchAll(
    "SELECT * FROM attendance_logs WHERE employee_id = ? AND log_date BETWEEN ? AND ? ORDER BY log_date",
    [$employeeId, $weekDates[0], $weekDates[6]]
);

$logMap = [];
foreach ($logs as $log) {
    $logMap[$log['log_date']] = $log;
}

$pageTitle = 'My Attendance';
$pageDescription = 'Your weekly attendance record.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">My Timesheet</h3>
    <form method="GET" class="d-flex gap-sm">
      <input type="date" name="week_start" class="form-control" value="<?php echo $weekStart; ?>">
      <button type="submit" class="btn btn-primary">Load</button>
    </form>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Clock In</th><th>Clock Out</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($weekDates as $date): 
          $log = $logMap[$date] ?? null;
        ?>
          <tr>
            <td><?php echo Helper::formatDate($date) . ' (' . date('D', strtotime($date)) . ')'; ?></td>
            <td><?php echo $log ? $log['clock_in'] : '-'; ?></td>
            <td><?php echo $log ? $log['clock_out'] : '-'; ?></td>
            <td><?php echo $log ? $log['hours_worked'] : '-'; ?></td>
            <td>
              <?php if ($log): ?>
                <span class="badge <?php echo $log['status'] === 'present' ? 'badge-success' : 'badge-warning'; ?>"><?php echo ucfirst($log['status']); ?></span>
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
