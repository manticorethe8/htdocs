<?php
/**
 * Grant Individual Permission
 * Washington Healthcare EMDM
 * Grant permission to specific user with expiry and reason.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['user_id'] ?? 0);
if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$user = Database::fetchOne("SELECT id, first_name, last_name, email FROM system_users WHERE id = ? LIMIT 1", [$userId]);
if (!$user) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$permissions = Database::fetchAll("SELECT id, permission_code, permission_name, module_name FROM permissions WHERE is_active = 1 ORDER BY module_name, permission_code");

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permId = intval($_POST['permission_id'] ?? 0);
    $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $reason = trim($_POST['reason'] ?? '');

    if (!$permId) {
        $error = 'Please select a permission.';
    } elseif (empty($reason)) {
        $error = 'Reason is required.';
    } else {
        $result = UserManager::grantPermission($userId, $permId, $expiryDate, $reason);
        if ($result) {
            Toast::success('Permission granted successfully.');
            header('Location: ' . BASE_URL . '/modules/master_admin/user_management/view_user.php?id=' . $userId);
            exit;
        } else {
            $error = 'Failed to grant permission.';
        }
    }
}

$pageTitle = 'Grant Permission';
$pageDescription = 'Grant permission to ' . Helper::e($user['first_name']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Grant Permission</h3></div>
      <form method="POST">
        <div class="card-body">
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>
          <div class="form-group">
            <label class="form-label">User</label>
            <div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?></div>
          </div>
          <div class="form-group">
            <label class="form-label" for="permission_id">Permission <span class="required">*</span></label>
            <select name="permission_id" id="permission_id" class="form-select" required>
              <option value="">Select...</option>
              <?php foreach ($permissions as $perm): ?>
                <option value="<?php echo $perm['id']; ?>"><?php echo Helper::e($perm['permission_name']); ?> (<?php echo Helper::e($perm['permission_code']); ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="expiry_date">Expiry Date (optional)</label>
            <input type="date" name="expiry_date" id="expiry_date" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="reason">Reason <span class="required">*</span></label>
            <textarea name="reason" id="reason" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/view_user.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Grant</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
