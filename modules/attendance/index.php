<?php
/**
 * Attendance Dashboard
 * Washington Healthcare EMDM
 * Today summary, present/absent/late counts, department breakdown.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$today = date('Y-m-d');
$summary = Database::fetchOne(
    "SELECT 
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) as on_leave
     FROM attendance_logs WHERE log_date = ?",
    [$today]
);

$deptAttendance = Database::fetchAll(
    "SELECT d.department_name,
        SUM(CASE WHEN al.status = 'present' THEN 1 ELSE 0 END) as present,
        COUNT(al.id) as total
     FROM departments d
     LEFT JOIN employees e ON d.id = e.department_id
     LEFT JOIN attendance_logs al ON e.employee_id = al.employee_id AND al.log_date = ?
     GROUP BY d.id, d.department_name"
, [$today]);

$pageTitle = 'Attendance';
$pageDescription = 'Daily attendance overview.';

ob_start();
?>

<div class="row">
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Present</span><div class="stat-card-icon success">✓</div></div>
      <div class="stat-card-value"><?php echo $summary['present'] ?? 0; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Absent</span><div class="stat-card-icon danger">✕</div></div>
      <div class="stat-card-value"><?php echo $summary['absent'] ?? 0; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Late</span><div class="stat-card-icon warning">⏱</div></div>
      <div class="stat-card-value"><?php echo $summary['late'] ?? 0; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">On Leave</span><div class="stat-card-icon secondary">📅</div></div>
      <div class="stat-card-value"><?php echo $summary['on_leave'] ?? 0; ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Department Breakdown — <?php echo date('M d, Y'); ?></h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>Department</th><th>Present</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($deptAttendance as $d): ?>
          <tr>
            <td><?php echo Helper::e($d['department_name']); ?></td>
            <td><?php echo $d['present'] ?? 0; ?></td>
            <td><?php echo $d['total'] ?? 0; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
