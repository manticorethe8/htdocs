<?php
/**
 * Allowances Management
 * Washington Healthcare EMDM
 * Allowance types CRUD and employee assignment.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$types = Database::fetchAll("SELECT * FROM allowance_types WHERE is_active = 1 ORDER BY type_name");
$employees = Database::fetchAll("SELECT employee_id, first_name, father_name FROM employees WHERE employment_status = 'active' ORDER BY first_name");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_allowance'])) {
    $empId = $_POST['employee_id'] ?? '';
    $typeId = intval($_POST['allowance_type_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $effectiveDate = $_POST['effective_date'] ?? date('Y-m-d');

    if (!$empId || !$typeId || $amount <= 0) {
        $error = 'All fields are required and amount must be greater than 0.';
    } else {
        try {
            Database::query(
                "INSERT INTO employee_allowances (employee_id, allowance_type_id, amount, effective_date, is_active)
                 VALUES (?, ?, ?, ?, 1)",
                [$empId, $typeId, $amount, $effectiveDate]
            );
            AuditTrail::log('employee_allowances', Database::lastInsertId(), 'create', null, [
                'employee_id' => $empId, 'allowance_type_id' => $typeId, 'amount' => $amount
            ]);
            $success = 'Allowance assigned successfully.';
        } catch (PDOException $e) {
            $error = 'Failed to assign allowance.';
        }
    }
}

$pageTitle = 'Allowances';
$pageDescription = 'Manage employee allowances.';

ob_start();
?>

<div class="row">
  <div class="col-8 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Allowance Types</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr><th>Type</th><th>Code</th><th>Taxable</th><th>Default Amount</th></tr>
          </thead>
          <tbody>
            <?php foreach ($types as $t): ?>
              <tr>
                <td><strong><?php echo Helper::e($t['type_name']); ?></strong></td>
                <td><?php echo Helper::e($t['type_code']); ?></td>
                <td><?php echo $t['is_taxable'] ? 'Yes' : 'No'; ?></td>
                <td><?php echo Helper::formatMoney($t['default_amount']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-4 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Assign Allowance</h3></div>
      <form method="POST">
        <div class="card-body">
          <?php if ($success): ?><div class="inline-alert success"><?php echo Helper::e($success); ?></div><?php endif; ?>
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>

          <div class="form-group">
            <label class="form-label">Employee</label>
            <select name="employee_id" class="form-select" required>
              <option value="">Select...</option>
              <?php foreach ($employees as $e): ?>
                <option value="<?php echo $e['employee_id']; ?>"><?php echo Helper::e($e['first_name'] . ' ' . $e['father_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Allowance Type</label>
            <select name="allowance_type_id" class="form-select" required>
              <option value="">Select...</option>
              <?php foreach ($types as $t): ?>
                <option value="<?php echo $t['id']; ?>"><?php echo Helper::e($t['type_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Amount</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
          </div>
          <div class="form-group">
            <label class="form-label">Effective Date</label>
            <input type="date" name="effective_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
          </div>
        </div>
        <div class="card-footer">
          <button type="submit" name="assign_allowance" class="btn btn-primary" data-loading>Assign</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
