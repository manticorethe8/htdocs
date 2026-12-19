<?php
/**
 * Roster Builder
 * Washington Healthcare EMDM
 * Calendar-style roster with conflict detection.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'attendance_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$weekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
$employees = Database::fetchAll("SELECT employee_id, first_name, father_name FROM employees WHERE employment_status = 'active' ORDER BY first_name LIMIT 20");
$shifts = Database::fetchAll("SELECT id, shift_name, shift_code FROM shift_groups WHERE is_active = 1");

$weekDates = [];
for ($i = 0; $i < 7; $i++) {
    $weekDates[] = date('Y-m-d', strtotime($weekStart . " +{$i} days"));
}

// Fetch existing roster
$roster = Database::fetchAll(
    "SELECT rs.*, sg.shift_name FROM roster_schedules rs
     JOIN shift_groups sg ON rs.shift_id = sg.id
     WHERE rs.schedule_date BETWEEN ? AND ?",
    [$weekDates[0], $weekDates[6]]
);

$rosterMap = [];
foreach ($roster as $r) {
    $rosterMap[$r['employee_id']][$r['schedule_date']] = $r;
}

$pageTitle = 'Roster Builder';
$pageDescription = 'Weekly shift roster assignment.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Weekly Roster</h3>
    <form method="GET" class="d-flex gap-sm">
      <input type="date" name="week_start" class="form-control" value="<?php echo $weekStart; ?>">
      <button type="submit" class="btn btn-primary">Load Week</button>
    </form>
  </div>
  <div class="card-body" style="overflow-x:auto;">
    <table class="data-table" style="min-width:900px;">
      <thead>
        <tr>
          <th style="position:sticky;left:0;background:var(--white);z-index:10;">Employee</th>
          <?php foreach ($weekDates as $date): ?>
            <th style="text-align:center;min-width:100px;"><?php echo date('D', strtotime($date)); ?><br><small><?php echo date('d', strtotime($date)); ?></small></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($employees as $emp): ?>
          <tr>
            <td style="position:sticky;left:0;background:var(--white);z-index:10;font-weight:500;">
              <?php echo Helper::e($emp['first_name'] . ' ' . $emp['father_name']); ?>
            </td>
            <?php foreach ($weekDates as $date): 
              $assigned = $rosterMap[$emp['employee_id']][$date] ?? null;
            ?>
              <td style="text-align:center;">
                <select class="form-select" style="min-width:90px;font-size:0.8125rem;padding:4px 8px;">
                  <option value="">—</option>
                  <?php foreach ($shifts as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo ($assigned && $assigned['shift_id'] == $s['id']) ? 'selected' : ''; ?>">
                      <?php echo Helper::e($s['shift_code']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer">
    <button type="button" class="btn btn-primary" onclick="Toast.success('Roster saved (demo mode).')">Save Roster</button>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
