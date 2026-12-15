<?php
/**
 * User Management List
 * Washington Healthcare EMDM
 * Full user list with search, sort, paginate, export.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;

// Build query
$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = "(su.username LIKE ? OR su.email LIKE ? OR su.first_name LIKE ? OR su.last_name LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($roleFilter) {
    $where[] = "EXISTS (SELECT 1 FROM user_role_assignments ura2 JOIN roles r2 ON ura2.role_id = r2.id WHERE ura2.user_id = su.id AND r2.role_code = ? AND ura2.is_active = 1)";
    $params[] = $roleFilter;
}

if ($statusFilter !== '') {
    $where[] = "su.is_active = ?";
    $params[] = $statusFilter;
}

$whereSql = implode(' AND ', $where);

try {
    // Count
    $countRow = Database::fetchOne("SELECT COUNT(*) as cnt FROM system_users su WHERE {$whereSql}", $params);
    $total = $countRow['cnt'] ?? 0;

    // Users
    $offset = ($page - 1) * $perPage;
    $users = Database::fetchAll(
        "SELECT su.*, GROUP_CONCAT(DISTINCT r.role_name SEPARATOR ', ') as roles
         FROM system_users su
         LEFT JOIN user_role_assignments ura ON su.id = ura.user_id AND ura.is_active = 1
         LEFT JOIN roles r ON ura.role_id = r.id
         WHERE {$whereSql}
         GROUP BY su.id
         ORDER BY su.created_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );

    $allRoles = Database::fetchAll("SELECT role_code, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");
} catch (PDOException $e) {
    error_log("[USER MANAGEMENT ERROR] " . $e->getMessage());
    $users = [];
    $total = 0;
    $allRoles = [];
}

$pageTitle = 'User Management';
$pageDescription = 'Manage system users, roles, and access.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <div class="table-toolbar" style="border:none;padding:0;background:none;">
      <div class="table-toolbar-left">
        <div class="search-input-wrapper" style="width:260px;">
          <span class="search-icon">🔍</span>
          <input type="text" class="form-control table-search" placeholder="Search users..." value="<?php echo Helper::e($search); ?>">
        </div>
        <select class="form-select" style="width:160px;" onchange="location.search='?role='+this.value+'&status=<?php echo $statusFilter; ?>'">
          <option value="">All Roles</option>
          <?php foreach ($allRoles as $r): ?>
            <option value="<?php echo $r['role_code']; ?>" <?php echo $roleFilter === $r['role_code'] ? 'selected' : ''; ?>><?php echo Helper::e($r['role_name']); ?></option>
          <?php endforeach; ?>
        </select>
        <select class="form-select" style="width:140px;" onchange="location.search='?role=<?php echo $roleFilter; ?>&status='+this.value">
          <option value="">All Status</option>
          <option value="1" <?php echo $statusFilter === '1' ? 'selected' : ''; ?>>Active</option>
          <option value="0" <?php echo $statusFilter === '0' ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </div>
      <div class="table-toolbar-right">
        <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/create_user.php'; ?>" class="btn btn-primary">+ Create User</a>
        <button class="btn btn-outline-primary table-export">Export CSV</button>
      </div>
    </div>
  </div>

  <div class="card-body" style="padding:0;">
    <div class="table-wrapper" style="border:none;box-shadow:none;">
      <table class="data-table">
        <thead>
          <tr>
            <th class="sortable">User</th>
            <th class="sortable">Email</th>
            <th class="sortable">Roles</th>
            <th class="sortable">Status</th>
            <th class="sortable">Last Login</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $user): ?>
            <tr>
              <td>
                <div class="td-user">
                  <div class="td-user-avatar"><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></div>
                  <div class="td-user-info">
                    <div class="td-user-name"><?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?></div>
                    <div class="td-user-meta">@<?php echo Helper::e($user['username']); ?></div>
                  </div>
                </div>
              </td>
              <td><?php echo Helper::e($user['email']); ?></td>
              <td><?php echo Helper::e($user['roles'] ?? 'None'); ?></td>
              <td>
                <?php if ($user['is_active']): ?>
                  <span class="badge badge-success">Active</span>
                <?php else: ?>
                  <span class="badge badge-light">Inactive</span>
                <?php endif; ?>
              </td>
              <td><?php echo $user['last_login_at'] ? Helper::timeAgo($user['last_login_at']) : 'Never'; ?></td>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/view_user.php?id='; ?><?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                  <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/edit_user.php?id='; ?><?php echo $user['id']; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($users)): ?>
            <tr>
              <td colspan="6">
                <div class="empty-state">
                  <div class="empty-state-icon">👤</div>
                  <div class="empty-state-title">No users found</div>
                  <div class="empty-state-text">Try adjusting your search or filters.</div>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="pagination">
        <div class="pagination-info">Showing <?php echo count($users); ?> of <?php echo $total; ?></div>
        <div class="pagination-controls">
          <?php
          $totalPages = max(1, ceil($total / $perPage));
          $prev = max(1, $page - 1);
          $next = min($totalPages, $page + 1);
          ?>
          <a href="?page=<?php echo $prev; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $roleFilter; ?>&status=<?php echo $statusFilter; ?>" class="pagination-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">Prev</a>
          <span class="pagination-btn active"><?php echo $page; ?> / <?php echo $totalPages; ?></span>
          <a href="?page=<?php echo $next; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $roleFilter; ?>&status=<?php echo $statusFilter; ?>" class="pagination-btn <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">Next</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
