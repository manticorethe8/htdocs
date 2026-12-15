<?php
/**
 * Assign Role to User
 * Washington Healthcare EMDM
 * Optional expiry, reason required, permission diff preview, email user.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['user_id'] ?? 0);
$roleId = intval($_POST['role_id'] ?? 0);

if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$user = Database::fetchOne("SELECT id, first_name, last_name, email FROM system_users WHERE id = ? LIMIT 1", [$userId]);
if (!$user) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$roles = Database::fetchAll("SELECT id, role_code, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $reason = trim($_POST['reason'] ?? '');

    if (!$roleId) {
        $error = 'Please select a role.';
    } elseif (empty($reason)) {
        $error = 'Reason is required.';
    } else {
        $result = UserManager::assignRole($userId, $roleId, $expiryDate, $reason);
        if ($result) {
            Toast::success('Role assigned successfully.');
            header('Location: ' . BASE_URL . '/modules/master_admin/user_management/view_user.php?id=' . $userId);
            exit;
        } else {
            $error = 'Failed to assign role. User may already have this role.';
        }
    }
}

$pageTitle = 'Assign Role';
$pageDescription = 'Assign role to ' . Helper::e($user['first_name'] . ' ' . $user['last_name']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Assign Role</h3>
      </div>
      <form method="POST" action="">
        <div class="card-body">
          <?php if ($error): ?>
            <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label">User</label>
            <div class="form-control" style="background:var(--bg-light);">
              <?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?> (<?php echo Helper::e($user['email']); ?>)
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="role_id">Role <span class="required">*</span></label>
            <select name="role_id" id="role_id" class="form-select" required>
              <option value="">Select a role...</option>
              <?php foreach ($roles as $role): ?>
                <option value="<?php echo $role['id']; ?>"><?php echo Helper::e($role['role_name']); ?> (<?php echo Helper::e($role['role_code']); ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="expiry_date">Expiry Date (optional)</label>
            <input type="date" name="expiry_date" id="expiry_date" class="form-control">
          </div>

          <div class="form-group">
            <label class="form-label" for="reason">Reason <span class="required">*</span></label>
            <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Why is this role being assigned?" required></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/view_user.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Assign Role</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
