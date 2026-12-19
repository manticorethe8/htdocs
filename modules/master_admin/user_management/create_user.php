<?php
/**
 * Create User — 5-Step Wizard
 * Washington Healthcare EMDM
 * Basic info → Roles → Extra permissions → Account options → Review
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

$maId = Auth::id();
$step = min(5, max(1, intval($_POST['wizard_step'] ?? $_GET['step'] ?? 1)));
$error = '';

// Load reference data
try {
    $roles = Database::fetchAll("SELECT id, role_code, role_name, is_system_role FROM roles WHERE is_active = 1 ORDER BY role_name");
    $permissions = Database::fetchAll("SELECT id, permission_code, permission_name, module_name FROM permissions WHERE is_active = 1 ORDER BY module_name, permission_code");
} catch (PDOException $e) {
    $roles = $permissions = [];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wizardData = $_SESSION['wizard_create_user'] ?? [];

    if ($step === 1) {
        $wizardData['first_name'] = trim($_POST['first_name'] ?? '');
        $wizardData['last_name'] = trim($_POST['last_name'] ?? '');
        $wizardData['email'] = trim($_POST['email'] ?? '');
        $wizardData['username'] = trim($_POST['username'] ?? '');
        $wizardData['phone'] = trim($_POST['phone'] ?? '');

        $v = new Validator();
        if (!$v->validate($_POST, [
            'first_name' => 'required|alpha|min:2|max:50',
            'last_name' => 'required|alpha|min:2|max:50',
            'email' => 'required|email|max:100',
            'username' => 'required|alpha_num|min:3|max:50',
            'phone' => 'phone|max:20',
        ])) {
            $error = $v->firstError();
        } else {
            $step = 2;
        }
    } elseif ($step === 2) {
        $wizardData['role_ids'] = $_POST['role_ids'] ?? [];
        $step = 3;
    } elseif ($step === 3) {
        $wizardData['permission_ids'] = $_POST['permission_ids'] ?? [];
        $step = 4;
    } elseif ($step === 4) {
        $wizardData['mfa_enabled'] = isset($_POST['mfa_enabled']) ? 1 : 0;
        $wizardData['account_expires_at'] = $_POST['account_expires_at'] ?? null;
        $wizardData['send_welcome_email'] = isset($_POST['send_welcome_email']) ? 1 : 0;
        $step = 5;
    } elseif ($step === 5) {
        // Create user
        $result = UserManager::createUser([
            'first_name' => $wizardData['first_name'],
            'last_name' => $wizardData['last_name'],
            'email' => $wizardData['email'],
            'username' => $wizardData['username'],
            'phone' => $wizardData['phone'] ?? null,
            'role_ids' => $wizardData['role_ids'] ?? [],
            'permission_ids' => $wizardData['permission_ids'] ?? [],
            'mfa_enabled' => $wizardData['mfa_enabled'] ?? 0,
            'account_expires_at' => $wizardData['account_expires_at'] ?? null,
            'send_welcome_email' => $wizardData['send_welcome_email'] ?? 1,
            'force_change_password' => 1,
        ]);

        if ($result['success']) {
            AuditTrail::logMasterAdmin(
                (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [$maId])['id'],
                'CREATE_USER',
                'system_users',
                (string)$result['user_id'],
                ['username' => $wizardData['username'], 'email' => $wizardData['email']]
            );
            unset($_SESSION['wizard_create_user']);
            Toast::success('User created successfully. Temporary password: ' . $result['temp_password']);
            header('Location: ' . BASE_URL . '/modules/master_admin/user_management/index.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }

    $_SESSION['wizard_create_user'] = $wizardData;
}

$wizardData = $_SESSION['wizard_create_user'] ?? [];

$pageTitle = 'Create User';
$pageDescription = 'Step ' . $step . ' of 5 — Create a new system user.';

ob_start();
?>

<?php if ($error): ?>
  <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
<?php endif; ?>

<div class="wizard-steps">
  <div class="wizard-step <?php echo $step > 1 ? 'completed' : ($step === 1 ? 'active' : ''); ?>">
    <span class="wizard-step-number">1</span> Basic Info
  </div>
  <div class="wizard-step-connector"></div>
  <div class="wizard-step <?php echo $step > 2 ? 'completed' : ($step === 2 ? 'active' : ''); ?>">
    <span class="wizard-step-number">2</span> Roles
  </div>
  <div class="wizard-step-connector"></div>
  <div class="wizard-step <?php echo $step > 3 ? 'completed' : ($step === 3 ? 'active' : ''); ?>">
    <span class="wizard-step-number">3</span> Permissions
  </div>
  <div class="wizard-step-connector"></div>
  <div class="wizard-step <?php echo $step > 4 ? 'completed' : ($step === 4 ? 'active' : ''); ?>">
    <span class="wizard-step-number">4</span> Options
  </div>
  <div class="wizard-step-connector"></div>
  <div class="wizard-step <?php echo $step === 5 ? 'active' : ''; ?>">
    <span class="wizard-step-number">5</span> Review
  </div>
</div>

<form method="POST" action="" data-validate>
  <input type="hidden" name="wizard_step" value="<?php echo $step; ?>">

  <?php if ($step === 1): ?>
    <div class="wizard-step-content">
      <div class="card">
        <div class="card-body">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
              <input type="text" name="first_name" id="first_name" class="form-control" value="<?php echo Helper::e($wizardData['first_name'] ?? ''); ?>" data-validate="required|alpha|min:2" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
              <input type="text" name="last_name" id="last_name" class="form-control" value="<?php echo Helper::e($wizardData['last_name'] ?? ''); ?>" data-validate="required|alpha|min:2" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="email">Email <span class="required">*</span></label>
              <input type="email" name="email" id="email" class="form-control" value="<?php echo Helper::e($wizardData['email'] ?? ''); ?>" data-validate="required|email" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="username">Username <span class="required">*</span></label>
              <input type="text" name="username" id="username" class="form-control" value="<?php echo Helper::e($wizardData['username'] ?? ''); ?>" data-validate="required|alpha_num|min:3" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Phone</label>
            <input type="tel" name="phone" id="phone" class="form-control" pattern="(?:\+2519\d{8}|09\d{8})" title="09XXXXXXXX or +2519XXXXXXXX" maxlength="13" placeholder="09XXXXXXXX or +2519XXXXXXXX" value="<?php echo Helper::e($wizardData['phone'] ?? ''); ?>">
          </div>
        </div>
        <div class="card-footer">
          <button type="submit" class="btn btn-primary">Next →</button>
        </div>
      </div>
    </div>

  <?php elseif ($step === 2): ?>
    <div class="wizard-step-content">
      <div class="card">
        <div class="card-body">
          <h4>Select Roles</h4>
          <div style="display:flex;flex-direction:column;gap:10px;margin-top:var(--gap-element);">
            <?php foreach ($roles as $role): ?>
              <label class="form-check" style="padding:10px;border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;transition:all var(--transition-fast);">
                <input type="checkbox" name="role_ids[]" value="<?php echo $role['id']; ?>" class="form-check-input" <?php echo in_array($role['id'], $wizardData['role_ids'] ?? []) ? 'checked' : ''; ?>>
                <span class="form-check-label">
                  <strong><?php echo Helper::e($role['role_name']); ?></strong>
                  <span style="color:var(--text-muted);font-size:0.8125rem;display:block;"><?php echo Helper::e($role['role_code']); ?> <?php echo $role['is_system_role'] ? '(System)' : ''; ?></span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-footer">
          <a href="?step=1" class="btn btn-outline-primary">← Back</a>
          <button type="submit" class="btn btn-primary">Next →</button>
        </div>
      </div>
    </div>

  <?php elseif ($step === 3): ?>
    <div class="wizard-step-content">
      <div class="card">
        <div class="card-body">
          <h4>Extra Permissions (Optional)</h4>
          <p style="color:var(--text-muted);font-size:0.875rem;">Grant individual permissions beyond the assigned roles.</p>
          <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:10px;margin-top:var(--gap-element);">
            <?php foreach ($permissions as $perm): ?>
              <label class="form-check" style="padding:10px;border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;">
                <input type="checkbox" name="permission_ids[]" value="<?php echo $perm['id']; ?>" class="form-check-input" <?php echo in_array($perm['id'], $wizardData['permission_ids'] ?? []) ? 'checked' : ''; ?>>
                <span class="form-check-label">
                  <strong><?php echo Helper::e($perm['permission_name']); ?></strong>
                  <span style="color:var(--text-muted);font-size:0.8125rem;display:block;"><?php echo Helper::e($perm['module_name']); ?> / <?php echo Helper::e($perm['permission_code']); ?></span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-footer">
          <a href="?step=2" class="btn btn-outline-primary">← Back</a>
          <button type="submit" class="btn btn-primary">Next →</button>
        </div>
      </div>
    </div>

  <?php elseif ($step === 4): ?>
    <div class="wizard-step-content">
      <div class="card">
        <div class="card-body">
          <h4>Account Options</h4>
          <div style="display:flex;flex-direction:column;gap:var(--gap-card);margin-top:var(--gap-element);">
            <label class="form-switch">
              <input type="checkbox" name="mfa_enabled" class="form-switch-input" <?php echo ($wizardData['mfa_enabled'] ?? 0) ? 'checked' : ''; ?>>
              <span class="form-switch-label">Enable MFA</span>
            </label>
            <div class="form-group" style="margin:0;">
              <label class="form-label" for="account_expires_at">Account Expiry Date (optional)</label>
              <input type="date" name="account_expires_at" id="account_expires_at" class="form-control" value="<?php echo Helper::e($wizardData['account_expires_at'] ?? ''); ?>">
            </div>
            <label class="form-switch">
              <input type="checkbox" name="send_welcome_email" class="form-switch-input" <?php echo ($wizardData['send_welcome_email'] ?? 1) ? 'checked' : ''; ?>>
              <span class="form-switch-label">Send welcome email with temporary password</span>
            </label>
          </div>
        </div>
        <div class="card-footer">
          <a href="?step=3" class="btn btn-outline-primary">← Back</a>
          <button type="submit" class="btn btn-primary">Next →</button>
        </div>
      </div>
    </div>

  <?php elseif ($step === 5): ?>
    <div class="wizard-step-content">
      <div class="card">
        <div class="card-body">
          <h4>Review</h4>
          <div style="margin-top:var(--gap-element);display:flex;flex-direction:column;gap:var(--gap-element);">
            <div>
              <strong style="color:var(--text-muted);font-size:0.8125rem;text-transform:uppercase;">Basic Info</strong>
              <p style="margin:4px 0 0;"><?php echo Helper::e(($wizardData['first_name'] ?? '') . ' ' . ($wizardData['last_name'] ?? '')); ?> — <?php echo Helper::e($wizardData['email'] ?? ''); ?> — @<?php echo Helper::e($wizardData['username'] ?? ''); ?></p>
            </div>
            <div>
              <strong style="color:var(--text-muted);font-size:0.8125rem;text-transform:uppercase;">Roles</strong>
              <p style="margin:4px 0 0;">
                <?php
                $selectedRoles = array_filter($roles, fn($r) => in_array($r['id'], $wizardData['role_ids'] ?? []));
                echo empty($selectedRoles) ? 'None' : implode(', ', array_map(fn($r) => $r['role_name'], $selectedRoles));
                ?>
              </p>
            </div>
            <div>
              <strong style="color:var(--text-muted);font-size:0.8125rem;text-transform:uppercase;">Extra Permissions</strong>
              <p style="margin:4px 0 0;"><?php echo count($wizardData['permission_ids'] ?? []); ?> selected</p>
            </div>
            <div>
              <strong style="color:var(--text-muted);font-size:0.8125rem;text-transform:uppercase;">Options</strong>
              <p style="margin:4px 0 0;">MFA: <?php echo ($wizardData['mfa_enabled'] ?? 0) ? 'Enabled' : 'Disabled'; ?> | Welcome Email: <?php echo ($wizardData['send_welcome_email'] ?? 1) ? 'Yes' : 'No'; ?></p>
            </div>
          </div>
        </div>
        <div class="card-footer">
          <a href="?step=4" class="btn btn-outline-primary">← Back</a>
          <button type="submit" class="btn btn-success" data-loading>✓ Create User</button>
        </div>
      </div>
    </div>
  <?php endif; ?>
</form>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
