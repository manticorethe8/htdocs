<?php
/**
 * Edit User
 * Washington Healthcare EMDM
 * Edit basic info and account settings with audit trail diff.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$userId = intval($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

try {
    $user = Database::fetchOne("SELECT * FROM system_users WHERE id = ? LIMIT 1", [$userId]);
    if (!$user) {
        header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldValues = $user;
    $updates = [];
    $params = [];

    $fields = ['first_name', 'last_name', 'email', 'username', 'phone'];
    foreach ($fields as $field) {
        $value = trim($_POST[$field] ?? '');
        if ($value !== $user[$field]) {
            $updates[] = "{$field} = ?";
            $params[] = $value;
        }
    }

    // Phone must be an Ethiopian number when it changes.
    $phone = trim($_POST['phone'] ?? '');
    if ($phone !== $user['phone'] && $phone !== '' && !preg_match('/^(?:\+2519\d{8}|09\d{8})$/', $phone)) {
        $error = 'Phone must be an Ethiopian number (09XXXXXXXX or +2519XXXXXXXX).';
        $updates = [];
        $params = [];
    }

    $isActive = isset($_POST['is_active']) ? 1 : 0;
    if ($isActive !== (int)$user['is_active']) {
        $updates[] = "is_active = ?";
        $params[] = $isActive;
    }

    $forceChange = isset($_POST['force_change_password']) ? 1 : 0;
    if ($forceChange !== (int)$user['force_change_password']) {
        $updates[] = "force_change_password = ?";
        $params[] = $forceChange;
    }

    $mfaEnabled = isset($_POST['mfa_enabled']) ? 1 : 0;
    if ($mfaEnabled !== (int)$user['mfa_enabled']) {
        $updates[] = "mfa_enabled = ?";
        $params[] = $mfaEnabled;
    }

    if (!empty($updates)) {
        try {
            $params[] = $userId;
            Database::query("UPDATE system_users SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?", $params);

            $newUser = Database::fetchOne("SELECT * FROM system_users WHERE id = ? LIMIT 1", [$userId]);
            AuditTrail::log('system_users', $userId, 'update', $oldValues, $newUser);
            AuditTrail::logMasterAdmin(
                (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
                'EDIT_USER',
                'system_users',
                (string)$userId,
                ['fields_changed' => array_keys(array_diff_assoc($newUser, $oldValues))]
            );

            $success = 'User updated successfully.';
            $user = $newUser;
        } catch (PDOException $e) {
            $error = 'Failed to update user: ' . $e->getMessage();
        }
    } else {
        $success = 'No changes made.';
    }
}

$pageTitle = 'Edit User';
$pageDescription = 'Edit user profile and account settings.';

ob_start();
?>

<?php if ($success): ?>
  <div class="inline-alert success"><?php echo Helper::e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
<?php endif; ?>

<div class="row">
  <div class="col-8 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Edit User</h3>
      </div>
      <form method="POST" action="" data-validate>
        <div class="card-body">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
              <input type="text" name="first_name" id="first_name" class="form-control" value="<?php echo Helper::e($user['first_name']); ?>" data-validate="required" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
              <input type="text" name="last_name" id="last_name" class="form-control" value="<?php echo Helper::e($user['last_name']); ?>" data-validate="required" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="email">Email <span class="required">*</span></label>
              <input type="email" name="email" id="email" class="form-control" value="<?php echo Helper::e($user['email']); ?>" data-validate="required|email" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="username">Username <span class="required">*</span></label>
              <input type="text" name="username" id="username" class="form-control" value="<?php echo Helper::e($user['username']); ?>" data-validate="required" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Phone</label>
            <input type="tel" name="phone" id="phone" class="form-control" pattern="(?:\+2519\d{8}|09\d{8})" title="09XXXXXXXX or +2519XXXXXXXX" maxlength="13" placeholder="09XXXXXXXX or +2519XXXXXXXX" value="<?php echo Helper::e($user['phone'] ?? ''); ?>">
          </div>

          <div style="margin-top:var(--gap-card);padding-top:var(--gap-card);border-top:1px solid var(--border);">
            <h4 style="font-size:1rem;margin-bottom:var(--gap-element);">Account Settings</h4>
            <div style="display:flex;flex-direction:column;gap:var(--gap-element);">
              <label class="form-switch">
                <input type="checkbox" name="is_active" class="form-switch-input" <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                <span class="form-switch-label">Account Active</span>
              </label>
              <label class="form-switch">
                <input type="checkbox" name="force_change_password" class="form-switch-input" <?php echo $user['force_change_password'] ? 'checked' : ''; ?>>
                <span class="form-switch-label">Force Password Change on Next Login</span>
              </label>
              <label class="form-switch">
                <input type="checkbox" name="mfa_enabled" class="form-switch-input" <?php echo $user['mfa_enabled'] ? 'checked' : ''; ?>>
                <span class="form-switch-label">Multi-Factor Authentication</span>
              </label>
            </div>
          </div>
        </div>
        <div class="card-footer">
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/index.php'; ?>" class="btn btn-outline-primary">Cancel</a>
          <button type="submit" class="btn btn-primary" data-loading>Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-4 col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-header-title">Quick Actions</h3>
      </div>
      <div class="card-body" style="display:flex;flex-direction:column;gap:var(--gap-element);">
        <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/view_user.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-primary">👤 View Profile</a>
        <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/reset_password.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-warning" data-confirm="Reset password for this user?">🔑 Reset Password</a>
        <?php if ($user['locked_until']): ?>
          <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/unlock_account.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-success">🔓 Unlock Account</a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/impersonate.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-secondary" data-confirm="Impersonate this user?">🎭 Impersonate</a>
        <a href="<?php echo BASE_URL . '/modules/master_admin/user_management/deactivate_user.php?id='; ?><?php echo $userId; ?>" class="btn btn-outline-danger" data-confirm="Deactivate this user account?">🚫 Deactivate</a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
