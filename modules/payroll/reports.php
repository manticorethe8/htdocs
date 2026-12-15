<?php
/**
 * Payroll Reports
 * Washington Healthcare EMDM
 * Summary, cost breakdown, tax liability, variance reports.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_view')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$runs = Database::fetchAll("SELECT * FROM payroll_runs ORDER BY pay_period_year DESC, pay_period_month DESC LIMIT 12");
$deptCosts = Database::fetchAll(
    "SELECT d.department_name, SUM(pr.net_salary) as total_cost
     FROM payroll_records pr
     JOIN employees e ON pr.employee_id = e.employee_id
     JOIN departments d ON e.department_id = d.id
     GROUP BY d.id, d.department_name
     ORDER BY total_cost DESC"
);

$pageTitle = 'Payroll Reports';
$pageDescription = 'Payroll analysis and export.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Payroll Summary by Period</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr><th>Period</th><th>Gross</th><th>Tax</th><th>Pension</th><th>Net</th></tr>
          </thead>
          <tbody>
            <?php foreach ($runs as $run): ?>
              <tr>
                <td><?php echo date('F Y', mktime(0,0,0,$run['pay_period_month'],1,$run['pay_period_year'])); ?></td>
                <td><?php echo Helper::formatMoney($run['total_gross']); ?></td>
                <td><?php echo Helper::formatMoney($run['total_tax']); ?></td>
                <td><?php echo Helper::formatMoney($run['total_pension']); ?></td>
                <td><strong><?php echo Helper::formatMoney($run['total_net']); ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Cost Breakdown by Department</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr><th>Department</th><th>Total Cost</th></tr>
          </thead>
          <tbody>
            <?php foreach ($deptCosts as $dc): ?>
              <tr>
                <td><?php echo Helper::e($dc['department_name']); ?></td>
                <td><strong><?php echo Helper::formatMoney($dc['total_cost']); ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
