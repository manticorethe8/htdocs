<?php
/**
 * Create Role
 * Washington Healthcare EMDM
 * Create custom roles with name, description, and module grouping.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleCode = strtoupper(trim($_POST['role_code'] ?? ''));
    $roleName = trim($_POST['role_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $moduleGroup = trim($_POST['module_group'] ?? '');

    $v = new Validator();
    if (!$v->validate($_POST, [
        'role_code' => 'required|alpha_num|min:3|max:30',
        'role_name' => 'required|min:3|max:50',
    ])) {
        $error = $v->firstError();
    } else {
        try {
            $existing = Database::fetchOne("SELECT id FROM roles WHERE role_code = ? LIMIT 1", [$roleCode]);
            if ($existing) {
                $error = 'Role code already exists.';
            } else {
                Database::query(
                    "INSERT INTO roles (role_code, role_name, description, module_group, is_system_role, is_active, created_at)
                     VALUES (?, ?, ?, ?, 0, 1, NOW())",
                    [$roleCode, $roleName, $description, $moduleGroup]
                );
                $newRoleId = Database::lastInsertId();

                AuditTrail::logMasterAdmin(
                    (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
                    'CREATE_ROLE',
                    'roles',
                    (string)$newRoleId,
                    ['role_code' => $roleCode, 'role_name' => $roleName]
                );

                Toast::success('Role created successfully.');
                header('Location: ' . BASE_URL . '/modules/master_admin/role_management/index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Failed to create role: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Create Role';
$pageDescription = 'Create a new custom role.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Create Role</h3>
      </div>
      <form method="POST" action="" data-validate>
        <div class="card-body">
          <?php if ($error): ?>
            <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
          <?php endif; ?>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="role_code">Role Code <span class="required">*</span></label>
              <input type="text" name="role_code" id="role_code" class="form-control" placeholder="e.g., CUSTOM_ROLE" data-validate="required|alpha_num|min:3" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="role_name">Role Name <span class="required">*</span></label>
              <input type="text" name="role_name" id="role_name" class="form-control" placeholder="e.g., Custom Role" data-validate="required|min:3" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="module_group">Module Group</label>
            <input type="text" name="module_group" id="module_group" class="form-control" placeholder="e.g., custom">
          </div>
          <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/role_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Create Role</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
