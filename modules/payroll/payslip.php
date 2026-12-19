<?php
/**
 * Payslip Generator
 * Washington Healthcare EMDM
 * Individual payslip with earnings, deductions, net pay.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$recordId = intval($_GET['id'] ?? 0);
if (!$recordId) {
    header('Location: ' . BASE_URL . '/modules/payroll/index.php');
    exit;
}

$record = Database::fetchOne(
    "SELECT pr.*, e.first_name, e.father_name, e.employee_id, prr.run_code, prr.pay_period_month, prr.pay_period_year
     FROM payroll_records pr
     JOIN employees e ON pr.employee_id = e.employee_id
     JOIN payroll_runs prr ON pr.payroll_run_id = prr.id
     WHERE pr.id = ?
     LIMIT 1",
    [$recordId]
);

if (!$record) {
    header('Location: ' . BASE_URL . '/modules/payroll/index.php');
    exit;
}

// RBAC: employees can view own payslip
$role = Auth::role();
$currentUser = Auth::user();
$isOwn = ($currentUser['employee_id'] === $record['employee_id']);
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_view') && !$isOwn) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$pageTitle = 'Payslip';

ob_start();
?>

<div class="card">
  <div class="card-body">
    <div style="text-align:center;margin-bottom:var(--gap-section);">
      <h2 style="color:var(--primary);margin-bottom:4px;">Washington Healthcare PLC</h2>
      <p style="color:var(--text-muted);">Payslip for <?php echo date('F Y', mktime(0,0,0,$record['pay_period_month'],1,$record['pay_period_year'])); ?></p>
    </div>

    <div style="display:flex;justify-content:space-between;margin-bottom:var(--gap-section);padding-bottom:var(--gap-card);border-bottom:2px solid var(--primary);">
      <div>
        <strong><?php echo Helper::e($record['first_name'] . ' ' . $record['father_name']); ?></strong><br>
        <span style="color:var(--text-muted);">ID: <?php echo Helper::e($record['employee_id']); ?></span>
      </div>
      <div style="text-align:right;">
        <span style="color:var(--text-muted);">Run: <?php echo Helper::e($record['run_code']); ?></span>
      </div>
    </div>

    <div class="row">
      <div class="col-6">
        <h4 style="color:var(--success);margin-bottom:var(--gap-element);">Earnings</h4>
        <table style="width:100%;font-size:0.9375rem;">
          <tr><td style="padding:6px 0;">Basic Salary</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['basic_salary']); ?></td></tr>
          <tr><td style="padding:6px 0;">Allowances</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['total_allowances']); ?></td></tr>
          <tr><td style="padding:6px 0;">Overtime</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['overtime_pay']); ?></td></tr>
          <tr style="border-top:2px solid var(--border);font-weight:700;"><td style="padding:8px 0;">Gross Salary</td><td style="text-align:right;"><?php echo Helper::formatMoney($record['gross_salary']); ?></td></tr>
        </table>
      </div>
      <div class="col-6">
        <h4 style="color:var(--danger);margin-bottom:var(--gap-element);">Deductions</h4>
        <table style="width:100%;font-size:0.9375rem;">
          <tr><td style="padding:6px 0;">Income Tax</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['income_tax']); ?></td></tr>
          <tr><td style="padding:6px 0;">Pension (Employee)</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['pension_employee']); ?></td></tr>
          <tr><td style="padding:6px 0;">Other Deductions</td><td style="text-align:right;font-weight:500;"><?php echo Helper::formatMoney($record['other_deductions'] ?? 0); ?></td></tr>
          <tr style="border-top:2px solid var(--border);font-weight:700;"><td style="padding:8px 0;">Total Deductions</td><td style="text-align:right;"><?php echo Helper::formatMoney($record['income_tax'] + $record['pension_employee'] + ($record['other_deductions'] ?? 0)); ?></td></tr>
        </table>
      </div>
    </div>

    <div style="margin-top:var(--gap-section);padding:var(--gap-card);background:var(--bg-light);border-radius:var(--card-radius);text-align:center;">
      <div style="font-size:0.875rem;color:var(--text-muted);">Net Pay</div>
      <div style="font-size:2rem;font-weight:700;color:var(--primary);"><?php echo Helper::formatMoney($record['net_salary']); ?></div>
    </div>
  </div>
  <div class="card-footer">
    <a href="<?php echo BASE_URL . '/modules/payroll/index.php'; ?>" class="btn btn-outline-primary">← Back</a>
    <button onclick="window.print()" class="btn btn-primary">🖨️ Print</button>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/print.php';
