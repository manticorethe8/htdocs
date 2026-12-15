<?php
/**
 * Deactivate User
 * Washington Healthcare EMDM
 * Deactivate with mandatory reason, revoke sessions, email user.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['id'] ?? 0);
if (!$userId || $userId === Auth::id()) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$user = Database::fetchOne("SELECT * FROM system_users WHERE id = ? LIMIT 1", [$userId]);
if (!$user) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if (empty($reason)) {
        $error = 'Deactivation reason is required.';
    } else {
        $result = UserManager::deactivateUser($userId, $reason);
        if ($result) {
            AuditTrail::logMasterAdmin(
                (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
                'DEACTIVATE_USER',
                'system_users',
                (string)$userId,
                ['reason' => $reason]
            );
            Toast::success('User deactivated successfully.');
            header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
            exit;
        } else {
            $error = 'Failed to deactivate user.';
        }
    }
}

$pageTitle = 'Deactivate User';
$pageDescription = 'Deactivate user account: ' . Helper::e($user['username']);

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title" style="color:var(--danger);">Deactivate User</h3>
      </div>
      <form method="POST" action="">
        <div class="card-body">
          <?php if ($error): ?>
            <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
          <?php endif; ?>

          <div class="alert-card critical" style="margin-bottom:var(--gap-card);">
            <div class="alert-card-icon">⚠️</div>
            <div class="alert-card-content">
              <div class="alert-card-title">You are about to deactivate:</div>
              <div class="alert-card-text">
                <strong><?php echo Helper::e($user['first_name'] . ' ' . $user['last_name']); ?></strong> (@<?php echo Helper::e($user['username']); ?>)<br>
                Email: <?php echo Helper::e($user['email']); ?>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="reason">Reason for Deactivation <span class="required">*</span></label>
            <textarea name="reason" id="reason" class="form-control" rows="4" placeholder="Enter a detailed reason for deactivation..." required></textarea>
          </div>

          <div class="form-check" style="margin-top:var(--gap-element);">
            <input type="checkbox" class="form-check-input" id="confirm" required>
            <label class="form-check-label" for="confirm">I understand this will revoke all active sessions and notify the user.</label>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-danger" data-loading>Deactivate User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
