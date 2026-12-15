<?php
/**
 * Reset Password Page
 * Washington Healthcare EMDM
 * Validates token and sets new password.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

if (Auth::check()) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$userId = null;

// Validate token
if (!empty($token)) {
    try {
        $tokenHash = hash('sha256', $token);
        $reset = Database::fetchOne(
            "SELECT pr.*, su.email, su.first_name, su.last_name
             FROM password_resets pr
             JOIN system_users su ON pr.user_id = su.id
             WHERE pr.token_hash = ? AND pr.expires_at > NOW() AND pr.used_at IS NULL
             ORDER BY pr.created_at DESC
             LIMIT 1",
            [$tokenHash]
        );

        if (!$reset) {
            $error = 'Invalid or expired reset link. Please request a new one.';
        } else {
            $userId = $reset['user_id'];
        }
    } catch (PDOException $e) {
        error_log("[RESET PASSWORD ERROR] " . $e->getMessage());
        $error = 'System error. Please try again later.';
    }
} else {
    $error = 'No reset token provided.';
}

// Process new password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userId) {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $validator = new Validator();
    $rules = [
        'password' => 'required|password|min:8',
        'confirm_password' => 'required|match:password',
    ];

    if (!$validator->validate($_POST, $rules)) {
        $error = $validator->firstError();
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            Database::query(
                "UPDATE system_users SET password_hash = ?, force_change_password = 0, password_changed_at = NOW() WHERE id = ?",
                [$hash, $userId]
            );

            // Mark token as used
            Database::query(
                "UPDATE password_resets SET used_at = NOW() WHERE id = ?",
                [$reset['id']]
            );

            Mailer::sendPasswordChanged($reset['email'], $reset['first_name'] . ' ' . $reset['last_name']);
            AuditTrail::log('system_users', $userId, 'password_reset_complete', null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? null]);

            $success = 'Your password has been reset successfully. You can now log in.';
        } catch (PDOException $e) {
            error_log("[RESET PASSWORD ERROR] " . $e->getMessage());
            $error = 'Failed to reset password. Please try again.';
        }
    }
}

$pageTitle = 'Reset Password';
$content = '';

ob_start();
?>

<form method="POST" action="" data-validate style="display:flex;flex-direction:column;gap:var(--gap-card);">
  <div style="text-align:center;margin-bottom:var(--gap-element);">
    <div style="width:64px;height:64px;background:var(--bg-light);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto var(--gap-element);font-size:1.5rem;">🔒</div>
    <h3 style="margin-bottom:4px;">Set New Password</h3>
    <p style="font-size:0.875rem;color:var(--text-muted);">Create a strong password for your account.</p>
  </div>

  <?php if ($success): ?>
    <div class="inline-alert success"><?php echo Helper::e($success); ?></div>
    <a href="<?php echo BASE_URL . '/modules/auth/login.php'; ?>" class="btn btn-primary w-100">Go to Login</a>
  <?php else: ?>
    <?php if ($error): ?>
      <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
    <?php endif; ?>

    <?php if ($userId): ?>
      <input type="hidden" name="token" value="<?php echo Helper::e($token); ?>">

      <div class="form-group">
        <label class="form-label" for="password">New Password <span class="required">*</span></label>
        <input type="password" name="password" id="password" class="form-control" placeholder="Min 8 chars, uppercase, lowercase, number, special" data-validate="required|password" required>
        <div class="invalid-feedback"></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm Password <span class="required">*</span></label>
        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat your new password" data-validate="required|match:password" required>
        <div class="invalid-feedback"></div>
      </div>

      <button type="submit" class="btn btn-primary w-100" data-loading>Reset Password</button>
    <?php endif; ?>

    <p style="text-align:center;font-size:0.875rem;color:var(--text-muted);margin-top:var(--gap-element);">
      <a href="<?php echo BASE_URL . '/modules/auth/login.php'; ?>" style="color:var(--secondary);">← Back to login</a>
    </p>
  <?php endif; ?>
</form>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/auth.php';
