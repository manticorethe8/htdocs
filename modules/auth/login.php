<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Helper.php';
require_once __DIR__ . '/../../core/AlertEngine.php';
require_once __DIR__ . '/../../core/AuditTrail.php';
if (Auth::check()) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ipKey = 'login_attempts_' . str_replace('.', '_', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $attempts = SessionManager::get($ipKey) ?? 0;

    if ($attempts >= 10) {
        $error = 'Too many login attempts. Please try again later.';
    } else {
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $result = Auth::attempt($username, $password);

            if ($result['success']) {
                $role = Auth::role();
                $redirect = BASE_URL . '/modules/dashboard/index.php';

                if ($role === 'EMPLOYEE') {
                    $redirect = BASE_URL . '/modules/self_service/index.php';
                }

                AuditTrail::log(
                    'system_users',
                    Auth::id(),
                    'login',
                    null,
                    ['ip' => $_SERVER['REMOTE_ADDR'] ?? null]
                );

                header('Location: ' . $redirect);
                exit;
            } else {
                $error = $result['message'];
                SessionManager::set($ipKey, $attempts + 1);
            }
        }
    }
}

$pageTitle = 'Login';
$content = '';

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Medicare Workforce | Sign In</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link href="assets/css/login-styles.css" rel="stylesheet">
</head>
<body>

<div class="login-page">
  <div class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
      <div class="col-12 col-lg-10 col-xl-9">

        <div class="login-shell">
          <div class="login-brand-panel">
             <div class="org-mark">
      
      <div>
        <div class="org-name">WASHINGTON HEALTHCARE</div>
        <div class="org-sub">People &amp; Culture</div>
      </div>
    </div>
            <span class="eyebrow"></span>
            <h1 class="brand-title">Your people,<br> in one place.</h1>
            <p class="brand-copy">A unified platform for human resource operations, governed by washington healthcare identity and access policies.</p>

            <ul class="brand-points">
              <li><i class="bi bi-check-circle-fill"></i> Centralized employee records</li>
              <li><i class="bi bi-check-circle-fill"></i> Attendance </li>
              <li><i class="bi bi-check-circle-fill"></i> Payroll and Reports </li>
            </ul>

            
    <div class="stat-rail">
      <div>
        <div class="stat-num">350 +</div>
        <div class="stat-label">Employees</div>
      </div>
      <div>
        <div class="stat-num">3</div>
        <div class="stat-label">Branchs</div>
      </div>
      <div>
        <div class="stat-num">20 +</div>
        <div class="stat-label">Departments</div>
      </div>
    </div>
          </div>

          <div class="login-form-panel">
            <div class="login-form-inner">

              <div class="login-header mb-4">
                <span class="eyebrow eyebrow-dark d-lg-none">Medicare HR</span>
                <h2>Sign in to your account</h2>
                <p>Enter your credentials to continue.</p>
              </div>
              <form method="POST" autocomplete="off" id="loginForm">
<?php if ($error): ?>
      <div class="alert text-danger bg-transparent  border-0   d-flex align-items-center py-1 px-2 mb-2 small"  id="errorAlert">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <?php echo Helper::e($error); ?>
      </div>
      <?php endif; ?>


       <?php if (!empty($_GET['timeout'])): ?>
      <div class="alert text-info  bg-transparent  border-0   d-flex align-items-center py-1 px-2 mb-2 small">
       <i class="bi bi-exclamation-diamond-fill text-info"></i>
        Your session has expired. Please log in again.
      </div>
      <?php endif; ?>
                <div class="mb-3">
                  <label for="loginEmail" class="form-label">Username</label>
                  <div class="input-icon-group">
                    <i class="bi bi-envelope"></i>
                    <input type="text" class="form-control" name="username" id="loginEmail" placeholder="Enter your username" required>
                  </div>
                  
                </div>

                <div class="mb-2">
                  <label for="loginPassword" class="form-label">Password</label>
                  <div class="input-icon-group">
                    <i class="bi bi-lock"></i>
                    <input type="password" name="password" class="form-control" id="loginPassword" placeholder="Enter your password" required minlength="6">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">
                      <i class="bi bi-eye"></i>
                    </button>
                  </div>
                
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="rememberMe">
                    <label class="form-check-label" for="rememberMe">Remember me</label>
                  </div>
                  <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <div id="loginAlert" class="login-alert d-none">
                  <i class="bi bi-exclamation-triangle-fill"></i>
                  <span id="loginAlertText"></span>
                </div>

                <button type="submit" class="btn btn-login w-100" id="loginBtn"><i class="bi bi-box-arrow-in-right"></i>
                  <span class="btn-text">Sign in</span>
                </button>

                <div class="divider"><span>or continue with</span></div>

                <div class="row g-2">
                  <div class="col-12">
                    <button type="button" class="btn btn-portal w-100" data-bs-toggle="modal" data-bs-target="#comingSoonModal"><i class="bi bi-person-badge-fill"></i>
          Self Service Portal
        </button>
                    
                  </div>
                 
                </div>

              </form>
              
      <div class="foot-note">
        Need support? Our ICT team is just one click away. </br>
        <button type="button" class="foot-link" data-bs-toggle="modal" data-bs-target="#itSupportModal"><i class="bi bi-headset"></i>  Contact IT Supports</button>
      </div>

             
<div class="modal fade" id="comingSoonModal" tabindex="-1" aria-labelledby="comingSoonLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center">
      <div class="modal-header border-0">
        <h5 class="modal-title mx-auto" id="comingSoonLabel">Self Service Portal</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pb-4">
        <div class="comingsoon-icon">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#1f4d38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <h6 class="brand-font mb-2" style="color:var(--evergreen-950); font-size:1.15rem;">Coming Soon</h6>
        <p class="text-muted mb-0" style="font-size:.9rem;">
          The Self Service Portal is currently being rolled out. You'll be able to update personal details, view payslips, and request leave here soon.
        </p>
      </div>
    </div>
  </div>
</div>


<div class="modal fade" id="itSupportModal" tabindex="-1" aria-labelledby="itSupportLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="itSupportLabel">Contact IT Support</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted mb-3" style="font-size:.85rem;">Reach out to any of our IT support team members below for login or system issues.</p>

        <div class="it-card">
          <div class="it-avatar"><img src="../../modules/auth/assets/support.webp" style=" width:44px; height:44px;"></div>
          <div class="flex-grow-1">
            <div class="it-name">Amanuel Girma</div>
            <div class="it-role">IT Technical Team</div>
          </div>
          <a href="tel: +251 994606024" class="it-phone">+251 994606024</a>
        </div>

        <div class="it-card">
          <div class="it-avatar"><img src="../../modules/auth/assets/support.webp" style=" width:44px; height:44px;"></div>
          <div class="flex-grow-1">
            <div class="it-name">Tekalign Getachew</div>
            <div class="it-role">IT Technical Team</div>
          </div>
          <a href="tel: +251 994505038" class="it-phone"> +251 994505038</a>
        </div>

        <div class="it-card">
          <div class="it-avatar"><img src="../../modules/auth/assets/support.webp" style=" width:44px; height:44px;"></div>
          <div class="flex-grow-1">
            <div class="it-name">Natenael Matiwos</div>
            <div class="it-role">IT Technical Team</div>
          </div>
          <a href="tel: +251 978333309" class="it-phone"> +251 978333309</a>
        </div>
      </div>
    </div>
  </div>
</div>
    

            </div>
          </div>

        </div>

      </div>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/login-script.js"></script>
</body>
</html>
