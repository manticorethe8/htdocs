<?php
/**
 * Overtime Management
 * Washington Healthcare EMDM
 * Overtime entry with supervisor approval workflow.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'payroll_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$overtimeEntries = Database::fetchAll(
    "SELECT ot.*, e.first_name, e.father_name
     FROM (
        SELECT al.id, al.employee_id, al.log_date, al.overtime_hours, al.status as approval_status, al.approved_by, 'attendance' as source
        FROM attendance_logs al WHERE al.overtime_hours > 0
     ) as ot
     JOIN employees e ON ot.employee_id = e.employee_id
     ORDER BY ot.log_date DESC
     LIMIT 50"
);

$pageTitle = 'Overtime';
$pageDescription = 'Overtime entries and approvals.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Overtime Entries</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>Date</th><th>OT Hours</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($overtimeEntries as $ot): ?>
          <tr>
            <td><?php echo Helper::e($ot['first_name'] . ' ' . $ot['father_name']); ?></td>
            <td><?php echo Helper::formatDate($ot['log_date']); ?></td>
            <td><?php echo $ot['overtime_hours']; ?></td>
            <td><span class="badge <?php echo $ot['approval_status'] === 'approved' ? 'badge-success' : 'badge-warning'; ?>"><?php echo ucfirst($ot['approval_status'] ?? 'Pending'); ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($overtimeEntries)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No overtime entries found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
