<?php
/**
 * Full Audit Log Viewer
 * Washington Healthcare EMDM
 * Date range, role, action filters, and CSV export.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$actionFilter = $_GET['action'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;

$where = ["maa.performed_at BETWEEN ? AND ?"];
$params = [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'];

if ($actionFilter) {
    $where[] = "maa.action = ?";
    $params[] = $actionFilter;
}

$whereSql = implode(' AND ', $where);

try {
    $countRow = Database::fetchOne("SELECT COUNT(*) as cnt FROM master_admin_audit maa WHERE {$whereSql}", $params);
    $total = $countRow['cnt'] ?? 0;

    $offset = ($page - 1) * $perPage;
    $auditLogs = Database::fetchAll(
        "SELECT maa.*, su.username, su.first_name, su.last_name
         FROM master_admin_audit maa
         LEFT JOIN system_users su ON maa.master_admin_id = su.id
         WHERE {$whereSql}
         ORDER BY maa.performed_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );

    $actions = Database::fetchAll("SELECT DISTINCT action FROM master_admin_audit ORDER BY action");
} catch (PDOException $e) {
    $auditLogs = [];
    $total = 0;
    $actions = [];
}

$pageTitle = 'Full Audit Log';
$pageDescription = 'Complete master admin audit trail.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <div class="table-toolbar" style="border:none;padding:0;background:none;">
      <div class="table-toolbar-left">
        <form method="GET" action="" style="display:flex;gap:var(--gap-element);flex-wrap:wrap;">
          <input type="date" name="date_from" class="form-control" value="<?php echo Helper::e($dateFrom); ?>" style="width:140px;">
          <input type="date" name="date_to" class="form-control" value="<?php echo Helper::e($dateTo); ?>" style="width:140px;">
          <select name="action" class="form-select" style="width:160px;">
            <option value="">All Actions</option>
            <?php foreach ($actions as $a): ?>
              <option value="<?php echo Helper::e($a['action']); ?>" <?php echo $actionFilter === $a['action'] ? 'selected' : ''; ?>><?php echo Helper::e($a['action']); ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
        </form>
      </div>
      <div class="table-toolbar-right">
        <button class="btn btn-outline-primary table-export">Export CSV</button>
      </div>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Admin</th>
          <th>Action</th>
          <th>Target</th>
          <th>Record</th>
          <th>IP</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditLogs as $log): ?>
          <tr>
            <td><?php echo Helper::e(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')); ?></td>
            <td><span class="badge badge-primary"><?php echo Helper::e($log['action']); ?></span></td>
            <td><?php echo Helper::e($log['target_table'] ?? 'N/A'); ?></td>
            <td><?php echo Helper::e($log['target_record_id'] ?? 'N/A'); ?></td>
            <td><?php echo Helper::e($log['ip_address'] ?? 'N/A'); ?></td>
            <td><?php echo Helper::formatDateTime($log['performed_at']); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($auditLogs)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No audit records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <div class="pagination">
      <div class="pagination-info">Showing <?php echo count($auditLogs); ?> of <?php echo $total; ?></div>
      <div class="pagination-controls">
        <?php
        $totalPages = max(1, ceil($total / $perPage));
        $prev = max(1, $page - 1);
        $next = min($totalPages, $page + 1);
        ?>
        <a href="?page=<?php echo $prev; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>&action=<?php echo $actionFilter; ?>" class="pagination-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">Prev</a>
        <span class="pagination-btn active"><?php echo $page; ?> / <?php echo $totalPages; ?></span>
        <a href="?page=<?php echo $next; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>&action=<?php echo $actionFilter; ?>" class="pagination-btn <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">Next</a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
