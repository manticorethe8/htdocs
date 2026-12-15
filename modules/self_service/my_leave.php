<?php
/**
 * My Leave (Self Service)
 * Washington Healthcare EMDM
 * Balance, request history, and apply link.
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

$balances = Database::fetchAll(
    "SELECT lb.*, lt.type_name FROM leave_balances lb
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     WHERE lb.employee_id = ? AND lb.year = ? AND lb.is_active = 1",
    [$employeeId, date('Y')]
);

$history = Database::fetchAll(
    "SELECT lr.*, lt.type_name FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     WHERE lr.employee_id = ?
     ORDER BY lr.created_at DESC
     LIMIT 20",
    [$employeeId]
);

$pageTitle = 'My Leave';
$pageDescription = 'Your leave balances and request history.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">My Balances</h3></div>
      <div class="card-body">
        <?php foreach ($balances as $b): 
          $remaining = $b['entitlement_days'] + $b['carried_over_days'] - $b['used_days'] - $b['pending_days'];
        ?>
          <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);">
            <span><?php echo Helper::e($b['type_name']); ?></span>
            <span><strong><?php echo number_format($remaining, 1); ?></strong> / <?php echo number_format($b['entitlement_days'], 1); ?> days</span>
          </div>
        <?php endforeach; ?>
        <a href="<?php echo BASE_URL . '/modules/leave/apply.php'; ?>" class="btn btn-primary w-100" style="margin-top:var(--gap-element);">Apply for Leave</a>
      </div>
    </div>
  </div>

  <div class="col-8 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">My Requests</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><?php echo Helper::e($h['type_name']); ?></td>
                <td><?php echo Helper::formatDate($h['start_date']) . ' - ' . Helper::formatDate($h['end_date']); ?></td>
                <td><?php echo $h['days_requested']; ?></td>
                <td><span class="badge <?php echo $h['status'] === 'approved' ? 'badge-success' : ($h['status'] === 'pending' ? 'badge-warning' : 'badge-light'); ?>"><?php echo ucfirst($h['status']); ?></span></td>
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
