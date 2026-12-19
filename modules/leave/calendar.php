<?php
/**
 * Leave Calendar
 * Washington Healthcare EMDM
 * Calendar view of approved leaves by department.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$month = intval($_GET['month'] ?? date('n'));
$year = intval($_GET['year'] ?? date('Y'));
$deptId = $_GET['department'] ?? '';

$firstDay = date('N', strtotime("{$year}-{$month}-01"));
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

$where = ["lr.status = 'approved'", "MONTH(lr.start_date) = ? OR MONTH(lr.end_date) = ?", "YEAR(lr.start_date) = ? OR YEAR(lr.end_date) = ?"];
$params = [$month, $month, $year, $year];

if ($deptId) {
    $where[] = "e.department_id = ?";
    $params[] = $deptId;
}

$whereSql = implode(' AND ', $where);

$leaves = Database::fetchAll(
    "SELECT lr.*, e.first_name, e.father_name, lt.type_name, lt.type_code
     FROM leave_requests lr
     JOIN employees e ON lr.employee_id = e.employee_id
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE {$whereSql}",
    $params
);

// Build day map
$dayLeaves = [];
foreach ($leaves as $leave) {
    $start = new DateTime($leave['start_date']);
    $end = new DateTime($leave['end_date']);
    while ($start <= $end) {
        $d = (int)$start->format('j');
        if ($start->format('n') == $month && $start->format('Y') == $year) {
            $dayLeaves[$d][] = $leave;
        }
        $start->modify('+1 day');
    }
}

$departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");

$pageTitle = 'Leave Calendar';
$pageDescription = 'Approved leave calendar for ' . date('F Y', mktime(0,0,0,$month,1,$year));

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Leave Calendar</h3>
    <form method="GET" class="d-flex gap-sm">
      <select name="month" class="form-select">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
        <?php endfor; ?>
      </select>
      <input type="number" name="year" class="form-control" value="<?php echo $year; ?>" style="width:80px;">
      <select name="department" class="form-select">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?php echo $d['id']; ?>" <?php echo $deptId == $d['id'] ? 'selected' : ''; ?>><?php echo Helper::e($d['department_name']); ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Go</button>
    </form>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(7, 1fr);gap:8px;text-align:center;font-weight:600;margin-bottom:8px;">
      <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(7, 1fr);gap:8px;">
      <?php for ($i = 1; $i < $firstDay; $i++): ?>
        <div style="min-height:80px;"></div>
      <?php endfor; ?>
      <?php for ($d = 1; $d <= $daysInMonth; $d++): 
        $isToday = ($d == date('j') && $month == date('n') && $year == date('Y'));
        $dayLvs = $dayLeaves[$d] ?? [];
      ?>
        <div style="min-height:80px;padding:6px;border:1px solid var(--border);border-radius:6px;background:<?php echo $isToday ? 'rgba(0,201,167,0.08)' : 'var(--white)'; ?>;">
          <div style="font-weight:600;font-size:0.875rem;<?php echo $isToday ? 'color:var(--accent);' : ''; ?>"><?php echo $d; ?></div>
          <?php foreach (array_slice($dayLvs, 0, 2) as $lv): ?>
            <div style="font-size:0.6875rem;margin-top:2px;padding:2px 4px;border-radius:4px;background:var(--bg-light);color:var(--text-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo Helper::e($lv['first_name'] . ' ' . $lv['father_name']); ?>">
              <?php echo Helper::e(Helper::truncate($lv['first_name'] . ' ' . $lv['father_name'], 12)); ?>
            </div>
          <?php endforeach; ?>
          <?php if (count($dayLvs) > 2): ?>
            <div style="font-size:0.6875rem;color:var(--text-muted);">+<?php echo count($dayLvs) - 2; ?> more</div>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
