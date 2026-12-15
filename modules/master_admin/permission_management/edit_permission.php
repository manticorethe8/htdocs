<?php
/**
 * Edit Permission
 * Washington Healthcare EMDM
 * Edit existing permission details.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$permId = intval($_GET['id'] ?? 0);
if (!$permId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/permission_management/index.php');
    exit;
}

$perm = Database::fetchOne("SELECT * FROM permissions WHERE id = ? LIMIT 1", [$permId]);
if (!$perm) {
    header('Location: ' . BASE_URL . '/modules/master_admin/permission_management/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permName = trim($_POST['permission_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $moduleName = trim($_POST['module_name'] ?? '');
    $action = $_POST['action'] ?? 'view';
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    try {
        Database::query(
            "UPDATE permissions SET permission_name = ?, description = ?, module_name = ?, action = ?, is_active = ? WHERE id = ?",
            [$permName, $description, $moduleName, $action, $isActive, $permId]
        );
        AuditTrail::logMasterAdmin(
            (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
            'EDIT_PERMISSION',
            'permissions',
            (string)$permId,
            []
        );
        $success = 'Permission updated.';
        $perm = Database::fetchOne("SELECT * FROM permissions WHERE id = ? LIMIT 1", [$permId]);
    } catch (PDOException $e) {
        $error = 'Failed to update permission.';
    }
}

$pageTitle = 'Edit Permission';
$pageDescription = 'Edit: ' . Helper::e($perm['permission_name']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Edit Permission</h3></div>
      <form method="POST">
        <div class="card-body">
          <?php if ($success): ?><div class="inline-alert success"><?php echo Helper::e($success); ?></div><?php endif; ?>
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>
          <div class="form-group">
            <label class="form-label">Code</label>
            <div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($perm['permission_code']); ?></div>
          </div>
          <div class="form-group">
            <label class="form-label" for="permission_name">Name</label>
            <input type="text" name="permission_name" id="permission_name" class="form-control" value="<?php echo Helper::e($perm['permission_name']); ?>">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="module_name">Module</label>
              <input type="text" name="module_name" id="module_name" class="form-control" value="<?php echo Helper::e($perm['module_name']); ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="action">Action</label>
              <select name="action" id="action" class="form-select">
                <?php foreach (['view','create','edit','delete','export','approve','admin'] as $a): ?>
                  <option value="<?php echo $a; ?>" <?php echo $perm['action'] === $a ? 'selected' : ''; ?>><?php echo ucfirst($a); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"><?php echo Helper::e($perm['description'] ?? ''); ?></textarea>
          </div>
          <label class="form-switch">
            <input type="checkbox" name="is_active" class="form-switch-input" <?php echo $perm['is_active'] ? 'checked' : ''; ?>>
            <span class="form-switch-label">Active</span>
          </label>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/permission_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
