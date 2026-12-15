<?php
/**
 * My Payslips (Self Service)
 * Washington Healthcare EMDM
 * View and download own payslips.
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

$payslips = Database::fetchAll(
    "SELECT pr.*, prr.pay_period_month, prr.pay_period_year, prr.run_code
     FROM payroll_records pr
     JOIN payroll_runs prr ON pr.payroll_run_id = prr.id
     WHERE pr.employee_id = ?
     ORDER BY prr.pay_period_year DESC, prr.pay_period_month DESC",
    [$employeeId]
);

$pageTitle = 'My Payslips';
$pageDescription = 'Your payslip history.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Payslip History</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Period</th><th>Run Code</th><th>Gross</th><th>Tax</th><th>Net</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($payslips as $p): ?>
          <tr>
            <td><?php echo date('F Y', mktime(0,0,0,$p['pay_period_month'],1,$p['pay_period_year'])); ?></td>
            <td><?php echo Helper::e($p['run_code']); ?></td>
            <td><?php echo Helper::formatMoney($p['gross_salary']); ?></td>
            <td><?php echo Helper::formatMoney($p['income_tax']); ?></td>
            <td><strong><?php echo Helper::formatMoney($p['net_salary']); ?></strong></td>
            <td><a href="<?php echo BASE_URL . '/modules/payroll/payslip.php?id='; ?><?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($payslips)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No payslips found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
