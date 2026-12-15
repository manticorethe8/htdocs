<?php
/**
 * Leave Application
 * Washington Healthcare EMDM
 * Employee submits leave request with balance check.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$user = Auth::user();
$employeeId = $user['employee_id'] ?? '';

if (!$employeeId) {
    Toast::error('No employee record linked to your account.');
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$leaveTypes = Database::fetchAll("SELECT * FROM leave_types WHERE is_active = 1 ORDER BY type_name");
$balances = Database::fetchAll(
    "SELECT lb.*, lt.type_name FROM leave_balances lb
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     WHERE lb.employee_id = ? AND lb.year = ? AND lb.is_active = 1",
    [$employeeId, date('Y')]
);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveTypeId = intval($_POST['leave_type_id'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    $daysRequested = Helper::dateDiff($startDate, $endDate);
    if ($daysRequested < 0) $daysRequested = 0;

    $balance = Database::fetchOne(
        "SELECT (entitlement_days - used_days - pending_days) as remaining FROM leave_balances
         WHERE employee_id = ? AND leave_type_id = ? AND year = ? LIMIT 1",
        [$employeeId, $leaveTypeId, date('Y')]
    );

    if (!$leaveTypeId || !$startDate || !$endDate || empty($reason)) {
        $error = 'All fields are required.';
    } elseif ($daysRequested <= 0) {
        $error = 'End date must be after start date.';
    } elseif ($balance && $balance['remaining'] < $daysRequested) {
        $error = 'Insufficient leave balance. Remaining: ' . $balance['remaining'] . ' days.';
    } else {
        try {
            Database::query(
                "INSERT INTO leave_requests (employee_id, leave_type_id, start_date, end_date, days_requested, reason, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())",
                [$employeeId, $leaveTypeId, $startDate, $endDate, $daysRequested, $reason]
            );
            AuditTrail::log('leave_requests', Database::lastInsertId(), 'create', null, [
                'employee_id' => $employeeId, 'leave_type_id' => $leaveTypeId, 'days' => $daysRequested
            ]);
            Toast::success('Leave request submitted successfully.');
            header('Location: ' . BASE_URL . '/modules/leave/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Failed to submit leave request.';
        }
    }
}

$pageTitle = 'Apply for Leave';
$pageDescription = 'Submit a new leave request.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">My Balances</h3></div>
      <div class="card-body">
        <?php foreach ($balances as $bal): ?>
          <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);">
            <span><?php echo Helper::e($bal['type_name']); ?></span>
            <span><strong><?php echo number_format($bal['entitlement_days'] - $bal['used_days'] - $bal['pending_days'], 1); ?></strong> / <?php echo number_format($bal['entitlement_days'], 1); ?> days</span>
          </div>
        <?php endforeach; ?>
        <?php if (empty($balances)): ?>
          <p style="color:var(--text-muted);">No leave balances configured.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-8 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">New Leave Request</h3></div>
      <form method="POST" data-validate>
        <div class="card-body">
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>

          <div class="form-group">
            <label class="form-label">Leave Type <span class="required">*</span></label>
            <select name="leave_type_id" class="form-select" required>
              <option value="">Select...</option>
              <?php foreach ($leaveTypes as $lt): ?>
                <option value="<?php echo $lt['id']; ?>"><?php echo Helper::e($lt['type_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Start Date <span class="required">*</span></label>
              <input type="date" name="start_date" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">End Date <span class="required">*</span></label>
              <input type="date" name="end_date" class="form-control" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Reason <span class="required">*</span></label>
            <textarea name="reason" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/leave/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Submit Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
