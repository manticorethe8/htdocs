<?php
/**
 * Revoke Role from User
 * Washington Healthcare EMDM
 * Reason required, email user on revoke.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['user_id'] ?? 0);
$roleId = intval($_GET['role_id'] ?? 0);

if (!$userId || !$roleId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$user = Database::fetchOne("SELECT id, first_name, last_name, email FROM system_users WHERE id = ? LIMIT 1", [$userId]);
$role = Database::fetchOne("SELECT id, role_name FROM roles WHERE id = ? LIMIT 1", [$roleId]);

if (!$user || !$role) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if (empty($reason)) {
        $error = 'Reason is required.';
    } else {
        $result = UserManager::revokeRole($userId, $roleId, $reason);
        if ($result) {
            Toast::success('Role revoked successfully.');
            header('Location: ' . BASE_URL . '/modules/master_admin/user_management/view_user.php?id=' . $userId);
            exit;
        } else {
            $error = 'Failed to revoke role.';
        }
    }
}

$pageTitle = 'Revoke Role';
$pageDescription = 'Revoke ' . Helper::e($role['role_name']) . ' from ' . Helper::e($user['first_name']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title" style="color:var(--danger);">Revoke Role</h3>
      </div>
      <form method="POST" action="">
        <div class="card-body">
          <?php if ($error): ?>
            <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
          <?php endif; ?>

          <div class="alert-card warning">
            <div class="alert-card-icon">⚠️</div>
            <div class="alert-card-content">
              <div class="alert-card-title">Revoke Role</div>
              <div class="alert-card-text">
                Remove <strong><?php echo Helper::e($role['role_name']); ?></strong> from <strong><?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?></strong>.
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="reason">Reason <span class="required">*</span></label>
            <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Why is this role being revoked?" required></textarea>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/view_user.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-danger" data-loading>Revoke Role</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
