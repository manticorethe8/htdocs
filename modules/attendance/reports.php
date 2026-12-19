<?php
/**
 * Attendance Reports
 * Washington Healthcare EMDM
 * Date range, department, employee filters with export.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$deptId = $_GET['department'] ?? '';

$where = ["al.log_date BETWEEN ? AND ?"];
$params = [$dateFrom, $dateTo];

if ($deptId) {
    $where[] = "e.department_id = ?";
    $params[] = $deptId;
}

$whereSql = implode(' AND ', $where);

$records = Database::fetchAll(
    "SELECT al.*, e.first_name, e.father_name, d.department_name
     FROM attendance_logs al
     JOIN employees e ON al.employee_id = e.employee_id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE {$whereSql}
     ORDER BY al.log_date DESC
     LIMIT 500",
    $params
);

$departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");

$pageTitle = 'Attendance Reports';
$pageDescription = 'Attendance history and analysis.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-sm flex-wrap">
      <input type="date" name="date_from" class="form-control" value="<?php echo $dateFrom; ?>">
      <input type="date" name="date_to" class="form-control" value="<?php echo $dateTo; ?>">
      <select name="department" class="form-select">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?php echo $d['id']; ?>" <?php echo $deptId == $d['id'] ? 'selected' : ''; ?>><?php echo Helper::e($d['department_name']); ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <button type="button" class="btn btn-outline-primary table-export">Export</button>
    </form>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Date</th><th>Employee</th><th>Department</th><th>Clock In</th><th>Clock Out</th><th>Hours</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($records as $r): ?>
          <tr>
            <td><?php echo Helper::formatDate($r['log_date']); ?></td>
            <td><?php echo Helper::e($r['first_name'] . ' ' . $r['father_name']); ?></td>
            <td><?php echo Helper::e($r['department_name'] ?? 'N/A'); ?></td>
            <td><?php echo $r['clock_in'] ?? '-'; ?></td>
            <td><?php echo $r['clock_out'] ?? '-'; ?></td>
            <td><?php echo $r['hours_worked'] ?? '-'; ?></td>
            <td><span class="badge <?php echo $r['status'] === 'present' ? 'badge-success' : ($r['status'] === 'late' ? 'badge-warning' : 'badge-light'); ?>"><?php echo ucfirst($r['status']); ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($records)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
