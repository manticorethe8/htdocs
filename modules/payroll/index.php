<?php
/**
 * Payroll Dashboard
 * Washington Healthcare EMDM
 * Current period status, total cost, headcount, pending items.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$role = Auth::role();
$isMA = Auth::isMasterAdmin();

if (!$isMA && !RBAC::hasPermission($role, 'payroll_view')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

try {
    $currentMonth = date('n');
    $currentYear = date('Y');

    $currentRun = Database::fetchOne(
        "SELECT * FROM payroll_runs WHERE pay_period_year = ? AND pay_period_month = ? LIMIT 1",
        [$currentYear, $currentMonth]
    );

    $totalCost = Database::fetchOne("SELECT SUM(net_salary) as total FROM payroll_records")['total'] ?? 0;
    $payrollHeadcount = Database::fetchOne("SELECT COUNT(DISTINCT employee_id) as cnt FROM payroll_records")['cnt'] ?? 0;
    $pendingPayslips = Database::fetchOne("SELECT COUNT(*) as cnt FROM payroll_records WHERE payslip_generated = 0")['cnt'] ?? 0;

    $recentRuns = Database::fetchAll("SELECT * FROM payroll_runs ORDER BY run_date DESC LIMIT 10");
} catch (PDOException $e) {
    $currentRun = null;
    $totalCost = 0;
    $payrollHeadcount = 0;
    $pendingPayslips = 0;
    $recentRuns = [];
}

$pageTitle = 'Payroll';
$pageDescription = 'Payroll management and processing.';

ob_start();
?>

<div class="row">
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Current Period</span>
        <div class="stat-card-icon primary">📅</div>
      </div>
      <div class="stat-card-value"><?php echo date('M Y'); ?></div>
      <div class="stat-card-trend <?php echo $currentRun ? 'up' : 'down'; ?>"><?php echo $currentRun ? ucfirst($currentRun['status']) : 'Not run'; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Total Payroll Cost</span>
        <div class="stat-card-icon accent">💰</div>
      </div>
      <div class="stat-card-value"><?php echo Helper::formatMoney($totalCost); ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Payroll Headcount</span>
        <div class="stat-card-icon secondary">👤</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($payrollHeadcount); ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header">
        <span class="stat-card-label">Pending Payslips</span>
        <div class="stat-card-icon warning">📄</div>
      </div>
      <div class="stat-card-value"><?php echo number_format($pendingPayslips); ?></div>
    </div>
  </div>
</div>

<div class="row" style="margin-top:var(--gap-section);">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Recent Payroll Runs</h3>
        <div class="card-header-actions">
          <a href="<?php echo BASE_URL . '/modules/payroll/run_payroll.php'; ?>" class="btn btn-primary">Run Payroll</a>
          <a href="<?php echo BASE_URL . '/modules/payroll/salary_structure.php'; ?>" class="btn btn-outline-primary">Salary Structures</a>
        </div>
      </div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr><th>Period</th><th>Run Date</th><th>Status</th><th>Employees</th><th>Gross</th><th>Tax</th><th>Net</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentRuns as $run): ?>
              <tr>
                <td><?php echo date('F Y', mktime(0,0,0,$run['pay_period_month'],1,$run['pay_period_year'])); ?></td>
                <td><?php echo Helper::formatDate($run['run_date']); ?></td>
                <td><span class="badge <?php echo $run['status'] === 'paid' ? 'badge-success' : ($run['status'] === 'locked' ? 'badge-warning' : 'badge-light'); ?>"><?php echo ucfirst($run['status']); ?></span></td>
                <td><?php echo number_format($run['employee_count']); ?></td>
                <td><?php echo Helper::formatMoney($run['total_gross']); ?></td>
                <td><?php echo Helper::formatMoney($run['total_tax']); ?></td>
                <td><?php echo Helper::formatMoney($run['total_net']); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($recentRuns)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No payroll runs yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
