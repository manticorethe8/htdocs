<?php
/**
 * Edit Role
 * Washington Healthcare EMDM
 * Edit allowed on non-system roles only.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$roleId = intval($_GET['id'] ?? 0);
if (!$roleId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
    exit;
}

$role = Database::fetchOne("SELECT * FROM roles WHERE id = ? LIMIT 1", [$roleId]);
if (!$role || $role['is_system_role']) {
    Toast::error('System roles cannot be modified.');
    header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleName = trim($_POST['role_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $moduleGroup = trim($_POST['module_group'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    try {
        Database::query(
            "UPDATE roles SET role_name = ?, description = ?, module_group = ?, is_active = ?, updated_at = NOW() WHERE id = ?",
            [$roleName, $description, $moduleGroup, $isActive, $roleId]
        );

        AuditTrail::logMasterAdmin(
            (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
            'EDIT_ROLE',
            'roles',
            (string)$roleId,
            ['role_name' => $roleName]
        );

        $success = 'Role updated successfully.';
        $role = Database::fetchOne("SELECT * FROM roles WHERE id = ? LIMIT 1", [$roleId]);
    } catch (PDOException $e) {
        $error = 'Failed to update role: ' . $e->getMessage();
    }
}

$pageTitle = 'Edit Role';
$pageDescription = 'Edit role: ' . Helper::e($role['role_name']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Edit Role</h3>
      </div>
      <form method="POST" action="">
        <div class="card-body">
          <?php if ($success): ?>
            <div class="inline-alert success"><?php echo Helper::e($success); ?></div>
          <?php endif; ?>
          <?php if ($error): ?>
            <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label">Role Code</label>
            <div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($role['role_code']); ?></div>
          </div>
          <div class="form-group">
            <label class="form-label" for="role_name">Role Name</label>
            <input type="text" name="role_name" id="role_name" class="form-control" value="<?php echo Helper::e($role['role_name']); ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="module_group">Module Group</label>
            <input type="text" name="module_group" id="module_group" class="form-control" value="<?php echo Helper::e($role['module_group'] ?? ''); ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"><?php echo Helper::e($role['description'] ?? ''); ?></textarea>
          </div>
          <label class="form-switch">
            <input type="checkbox" name="is_active" class="form-switch-input" <?php echo $role['is_active'] ? 'checked' : ''; ?>>
            <span class="form-switch-label">Active</span>
          </label>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
