<?php
/**
 * Leave Balances
 * Washington Healthcare EMDM
 * Balance summary per employee per leave type.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$role = Auth::role();
$isMA = Auth::isMasterAdmin();
$userId = Auth::id();

$targetEmpId = $_GET['employee_id'] ?? '';

// Self-service for employees
if (!$isMA && !RBAC::hasPermission($role, 'leave_view')) {
    $currentUser = Auth::user();
    $targetEmpId = $currentUser['employee_id'] ?? '';
}

$year = intval($_GET['year'] ?? date('Y'));

$where = ["lb.year = ?"];
$params = [$year];

if ($targetEmpId) {
    $where[] = "lb.employee_id = ?";
    $params[] = $targetEmpId;
}

$whereSql = implode(' AND ', $where);

$balances = Database::fetchAll(
    "SELECT lb.*, e.first_name, e.father_name, lt.type_name
     FROM leave_balances lb
     JOIN employees e ON lb.employee_id = e.employee_id
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     WHERE {$whereSql}
     ORDER BY e.first_name, lt.type_name",
    $params
);

$pageTitle = 'Leave Balances';
$pageDescription = 'Leave entitlement and usage summary.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Leave Balances — <?php echo $year; ?></h3>
    <?php if ($isMA || RBAC::hasPermission($role, 'leave_view')): ?>
      <form method="GET" class="d-flex gap-sm">
        <input type="text" name="employee_id" class="form-control" placeholder="Employee ID" value="<?php echo Helper::e($targetEmpId); ?>">
        <input type="number" name="year" class="form-control" value="<?php echo $year; ?>" style="width:100px;">
        <button type="submit" class="btn btn-primary">Filter</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>Leave Type</th><th>Entitled</th><th>Used</th><th>Pending</th><th>Remaining</th></tr>
      </thead>
      <tbody>
        <?php foreach ($balances as $b): 
          $remaining = $b['entitlement_days'] + $b['carried_over_days'] - $b['used_days'] - $b['pending_days'];
        ?>
          <tr>
            <td><?php echo Helper::e($b['first_name'] . ' ' . $b['father_name']); ?></td>
            <td><?php echo Helper::e($b['type_name']); ?></td>
            <td><?php echo number_format($b['entitlement_days'], 1); ?></td>
            <td><?php echo number_format($b['used_days'], 1); ?></td>
            <td><?php echo number_format($b['pending_days'], 1); ?></td>
            <td><strong><?php echo number_format($remaining, 1); ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($balances)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No balance records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
