<?php
/**
 * Role Management List
 * Washington Healthcare EMDM
 * Role list with user count and permission count per role.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

try {
    $roles = Database::fetchAll(
        "SELECT r.*,
                (SELECT COUNT(*) FROM user_role_assignments ura WHERE ura.role_id = r.id AND ura.is_active = 1) as user_count,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) as permission_count
         FROM roles r
         ORDER BY r.is_system_role DESC, r.role_name"
    );
} catch (PDOException $e) {
    $roles = [];
}

$pageTitle = 'Role Management';
$pageDescription = 'Manage system roles and their permissions.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Roles</h3>
    <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/create_role.php'; ?>" class="btn btn-primary">+ Create Role</a>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Role</th>
          <th>Code</th>
          <th>Module</th>
          <th>Users</th>
          <th>Permissions</th>
          <th>Type</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($roles as $role): ?>
          <tr>
            <td><strong><?php echo Helper::e($role['role_name']); ?></strong></td>
            <td><?php echo Helper::e($role['role_code']); ?></td>
            <td><?php echo Helper::e($role['module_group'] ?? 'N/A'); ?></td>
            <td><?php echo number_format($role['user_count']); ?></td>
            <td><?php echo number_format($role['permission_count']); ?></td>
            <td>
              <?php if ($role['is_system_role']): ?>
                <span class="badge badge-primary">System</span>
              <?php else: ?>
                <span class="badge badge-light">Custom</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/edit_role.php?id='; ?><?php echo $role['id']; ?>" class="btn btn-sm btn-outline-secondary <?php echo $role['is_system_role'] ? 'disabled' : ''; ?>">Edit</a>
                <?php if (!$role['is_system_role']): ?>
                  <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/delete_role.php?id='; ?><?php echo $role['id']; ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this role?">Delete</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
