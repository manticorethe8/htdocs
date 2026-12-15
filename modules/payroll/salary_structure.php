<?php
/**
 * Salary Structure
 * Washington Healthcare EMDM
 * Grade-based min/mid/max ranges and assignment to employees.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$grades = Database::fetchAll("SELECT * FROM job_grades WHERE is_active = 1 ORDER BY grade_level");

$pageTitle = 'Salary Structure';
$pageDescription = 'Manage grade-based salary ranges.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Salary Structures by Grade</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Grade</th><th>Level</th><th>Min Salary</th><th>Mid Salary</th><th>Max Salary</th><th>Description</th></tr>
      </thead>
      <tbody>
        <?php foreach ($grades as $g): ?>
          <tr>
            <td><strong><?php echo Helper::e($g['grade_name']); ?></strong></td>
            <td><?php echo $g['grade_level']; ?></td>
            <td><?php echo Helper::formatMoney($g['min_salary']); ?></td>
            <td><?php echo Helper::formatMoney($g['mid_salary']); ?></td>
            <td><?php echo Helper::formatMoney($g['max_salary']); ?></td>
            <td><?php echo Helper::e($g['description'] ?? 'N/A'); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
