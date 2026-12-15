<?php
/**
 * Run Payroll
 * Washington Healthcare EMDM
 * Select period, preview calculations, lock on confirm.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$month = intval($_POST['month'] ?? date('n'));
$year = intval($_POST['year'] ?? date('Y'));
$error = '';

// Check for duplicate
$existing = Database::fetchOne(
    "SELECT id FROM payroll_runs WHERE pay_period_year = ? AND pay_period_month = ? AND status IN ('locked','processed','paid') LIMIT 1",
    [$year, $month]
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_run'])) {
    if ($existing) {
        $error = 'Payroll already run for this period.';
    } else {
        try {
            Database::beginTransaction();

            $employees = Database::fetchAll(
                "SELECT e.employee_id, ep.basic_salary, ep.currency, ep.is_overtime_eligible
                 FROM employees e
                 JOIN employee_payroll ep ON e.employee_id = ep.employee_id
                 WHERE e.employment_status = 'active'"
            );

            $runCode = 'PR-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT);
            Database::query(
                "INSERT INTO payroll_runs (run_code, pay_period_month, pay_period_year, run_date, status, employee_count, processed_by)
                 VALUES (?, ?, ?, CURDATE(), 'locked', ?, ?)",
                [$runCode, $month, $year, count($employees), Auth::id()]
            );
            $runId = Database::lastInsertId();

            $totalGross = $totalTax = $totalPension = $totalNet = 0;

            foreach ($employees as $emp) {
                $basic = (float)$emp['basic_salary'];
                $allowances = 0; // Simplified
                $overtime = 0;
                $gross = $basic + $allowances + $overtime;
                $tax = Helper::calculateIncomeTax($gross);
                $pension = Helper::calculatePension($basic);
                $net = $gross - $tax - $pension;

                Database::query(
                    "INSERT INTO payroll_records (payroll_run_id, employee_id, basic_salary, total_allowances, overtime_pay, gross_salary, income_tax, pension_employee, net_salary)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$runId, $emp['employee_id'], $basic, $allowances, $overtime, $gross, $tax, $pension, $net]
                );

                $totalGross += $gross;
                $totalTax += $tax;
                $totalPension += $pension;
                $totalNet += $net;
            }

            Database::query(
                "UPDATE payroll_runs SET total_gross = ?, total_tax = ?, total_pension = ?, total_net = ? WHERE id = ?",
                [$totalGross, $totalTax, $totalPension, $totalNet, $runId]
            );

            Database::commit();
            AuditTrail::log('payroll_runs', $runId, 'create', null, ['month' => $month, 'year' => $year]);
            Toast::success('Payroll run completed successfully.');
            header('Location: ' . BASE_URL . '/modules/payroll/index.php');
            exit;
        } catch (PDOException $e) {
            Database::rollback();
            $error = 'Payroll run failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Run Payroll';
$pageDescription = 'Process monthly payroll.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Run Payroll</h3></div>
      <form method="POST">
        <div class="card-body">
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>
          <?php if ($existing): ?>
            <div class="inline-alert warning">Payroll has already been processed for this period.</div>
          <?php endif; ?>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="month">Month</label>
              <select name="month" id="month" class="form-select">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                  <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="year">Year</label>
              <input type="number" name="year" id="year" class="form-control" value="<?php echo $year; ?>">
            </div>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/payroll/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" name="confirm_run" class="btn btn-success" data-loading <?php echo $existing ? 'disabled' : ''; ?>>Run Payroll</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
