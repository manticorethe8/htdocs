<?php
/**
 * Permission Management List
 * Washington Healthcare EMDM
 * Permission CRUD listing.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

try {
    $permissions = Database::fetchAll(
        "SELECT p.*, COUNT(rp.role_id) as role_count
         FROM permissions p
         LEFT JOIN role_permissions rp ON p.id = rp.permission_id
         GROUP BY p.id
         ORDER BY p.module_name, p.permission_code"
    );
} catch (PDOException $e) {
    $permissions = [];
}

$pageTitle = 'Permission Management';
$pageDescription = 'Manage system permissions.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Permissions</h3>
    <a href="<?php echo BASE_URL . '/modules/master_admin/permission_management/create_permission.php'; ?>" class="btn btn-primary">+ Create Permission</a>
  </div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr>
          <th>Permission</th>
          <th>Code</th>
          <th>Module</th>
          <th>Action</th>
          <th>Roles</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($permissions as $perm): ?>
          <tr>
            <td><strong><?php echo Helper::e($perm['permission_name']); ?></strong></td>
            <td><?php echo Helper::e($perm['permission_code']); ?></td>
            <td><?php echo Helper::e($perm['module_name']); ?></td>
            <td><span class="badge badge-light"><?php echo Helper::e($perm['action']); ?></span></td>
            <td><?php echo number_format($perm['role_count']); ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="<?php echo BASE_URL . '/modules/master_admin/permission_management/edit_permission.php?id='; ?><?php echo $perm['id']; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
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
