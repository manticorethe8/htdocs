<?php
/**
 * Forgot Password Page
 * Washington Healthcare EMDM
 * Sends signed reset token via email.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

if (Auth::check()) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$message = '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $user = Database::fetchOne(
                "SELECT id, email, first_name, last_name FROM system_users WHERE email = ? AND is_active = 1 LIMIT 1",
                [$email]
            );

            if ($user) {
                // Generate token
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

                Database::query(
                    "INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
                     VALUES (?, ?, ?, NOW())",
                    [$user['id'], $tokenHash, $expiresAt]
                );

                // Send email
                $resetUrl = BASE_URL . '/modules/auth/reset_password.php?token=' . urlencode($token);
                Mailer::sendPasswordReset($user['email'], $user['first_name'] . ' ' . $user['last_name'], $resetUrl);

                AuditTrail::log('system_users', $user['id'], 'password_reset_requested', null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
            }

            // Always show success to prevent email enumeration
            $message = 'If an account exists with that email, a password reset link has been sent.';
        } catch (PDOException $e) {
            error_log("[FORGOT PASSWORD ERROR] " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}

$pageTitle = 'Forgot Password';
$content = '';

ob_start();
?>

<form method="POST" action="" data-validate style="display:flex;flex-direction:column;gap:var(--gap-card);">
  <div style="text-align:center;margin-bottom:var(--gap-element);">
    <div style="width:64px;height:64px;background:var(--bg-light);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto var(--gap-element);font-size:1.5rem;">🔑</div>
    <h3 style="margin-bottom:4px;">Reset Password</h3>
    <p style="font-size:0.875rem;color:var(--text-muted);">Enter your email and we'll send you a reset link.</p>
  </div>

  <?php if ($message): ?>
    <div class="inline-alert success"><?php echo Helper::e($message); ?></div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
  <?php endif; ?>

  <div class="form-group">
    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
    <input type="email" name="email" id="email" class="form-control" value="<?php echo Helper::e($email); ?>" placeholder="you@washingtonhealthcare.et" data-validate="required|email" required autofocus>
    <div class="invalid-feedback"></div>
  </div>

  <button type="submit" class="btn btn-primary w-100" data-loading>Send Reset Link</button>

  <p style="text-align:center;font-size:0.875rem;color:var(--text-muted);margin-top:var(--gap-element);">
    Remember your password? <a href="<?php echo BASE_URL . '/modules/auth/login.php'; ?>" style="color:var(--secondary);">Sign in</a>
  </p>
</form>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/auth.php';
