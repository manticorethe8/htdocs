<?php
/**
 * Create Permission
 * Washington Healthcare EMDM
 * Create new permissions with module group, code, and description.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permCode = strtoupper(trim($_POST['permission_code'] ?? ''));
    $permName = trim($_POST['permission_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $moduleName = trim($_POST['module_name'] ?? '');
    $action = $_POST['action'] ?? 'view';

    $v = new Validator();
    if (!$v->validate($_POST, [
        'permission_code' => 'required|alpha_num|min:3|max:50',
        'permission_name' => 'required|min:3|max:100',
        'module_name' => 'required|min:2|max:50',
    ])) {
        $error = $v->firstError();
    } else {
        try {
            $existing = Database::fetchOne("SELECT id FROM permissions WHERE permission_code = ? LIMIT 1", [$permCode]);
            if ($existing) {
                $error = 'Permission code already exists.';
            } else {
                Database::query(
                    "INSERT INTO permissions (permission_code, permission_name, description, module_name, action, is_active, created_at)
                     VALUES (?, ?, ?, ?, ?, 1, NOW())",
                    [$permCode, $permName, $description, $moduleName, $action]
                );
                $newId = Database::lastInsertId();
                AuditTrail::logMasterAdmin(
                    (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
                    'CREATE_PERMISSION',
                    'permissions',
                    (string)$newId,
                    ['permission_code' => $permCode]
                );
                Toast::success('Permission created.');
                header('Location: ' . BASE_URL . '/modules/master_admin/permission_management/index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Failed to create permission.';
        }
    }
}

$pageTitle = 'Create Permission';
$pageDescription = 'Create a new system permission.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Create Permission</h3></div>
      <form method="POST" data-validate>
        <div class="card-body">
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="permission_code">Code <span class="required">*</span></label>
              <input type="text" name="permission_code" id="permission_code" class="form-control" placeholder="e.g., EMPLOYEE_CREATE" data-validate="required" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="permission_name">Name <span class="required">*</span></label>
              <input type="text" name="permission_name" id="permission_name" class="form-control" placeholder="e.g., Create Employee" data-validate="required" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="module_name">Module <span class="required">*</span></label>
              <input type="text" name="module_name" id="module_name" class="form-control" placeholder="e.g., employee" data-validate="required" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="action">Action</label>
              <select name="action" id="action" class="form-select">
                <option value="view">View</option>
                <option value="create">Create</option>
                <option value="edit">Edit</option>
                <option value="delete">Delete</option>
                <option value="export">Export</option>
                <option value="approve">Approve</option>
                <option value="admin">Admin</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/permission_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Create</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
