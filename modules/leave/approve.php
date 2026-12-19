<?php
/**
 * Leave Approval Workflow
 * Washington Healthcare EMDM
 * Department Head / HR Admin approval with comments.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
$isMA = Auth::isMasterAdmin();

if (!$isMA && !RBAC::hasPermission($role, 'leave_approve')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$action = $_POST['action'] ?? '';
$requestId = intval($_POST['request_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $requestId && in_array($action, ['approve', 'reject'])) {
    $comment = trim($_POST['comment'] ?? '');
    $status = $action === 'approve' ? 'approved' : 'rejected';

    try {
        Database::query(
            "UPDATE leave_requests SET status = ?, approved_by = ?, approved_at = NOW(), approval_comment = ? WHERE id = ?",
            [$status, Auth::id(), $comment, $requestId]
        );

        // Update balance if approved
        if ($status === 'approved') {
            $req = Database::fetchOne("SELECT employee_id, leave_type_id, days_requested FROM leave_requests WHERE id = ?", [$requestId]);
            if ($req) {
                Database::query(
                    "UPDATE leave_balances SET used_days = used_days + ?, pending_days = pending_days - ?
                     WHERE employee_id = ? AND leave_type_id = ? AND year = ?",
                    [$req['days_requested'], $req['days_requested'], $req['employee_id'], $req['leave_type_id'], date('Y')]
                );
            }
        }

        AuditTrail::log('leave_requests', $requestId, $status, null, ['approved_by' => Auth::id()]);
        Toast::success('Leave request ' . $status . '.');
    } catch (PDOException $e) {
        Toast::error('Failed to process request.');
    }
    header('Location: ' . BASE_URL . '/modules/leave/approve.php');
    exit;
}

$requests = Database::fetchAll(
    "SELECT lr.*, e.first_name, e.father_name, e.employee_id, lt.type_name, d.department_name
     FROM leave_requests lr
     JOIN employees e ON lr.employee_id = e.employee_id
     JOIN leave_types lt ON lr.leave_type_id = lt.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE lr.status = 'pending'
     ORDER BY lr.created_at DESC"
);

$pageTitle = 'Approve Leave';
$pageDescription = 'Review and approve pending leave requests.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Pending Leave Requests</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $req): ?>
          <tr>
            <td><?php echo Helper::e($req['first_name'] . ' ' . $req['father_name']); ?><br><small style="color:var(--text-muted);"><?php echo Helper::e($req['department_name'] ?? ''); ?></small></td>
            <td><?php echo Helper::e($req['type_name']); ?></td>
            <td><?php echo Helper::formatDate($req['start_date']) . ' - ' . Helper::formatDate($req['end_date']); ?></td>
            <td><?php echo $req['days_requested']; ?></td>
            <td><?php echo Helper::e(Helper::truncate($req['reason'], 50)); ?></td>
            <td>
              <form method="POST" style="display:flex;gap:6px;">
                <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                <input type="text" name="comment" class="form-control" placeholder="Comment" style="width:120px;">
                <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">✓</button>
                <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">✕</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($requests)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No pending requests.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
