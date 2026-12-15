<?php
/**
 * Auth Layout Wrapper
 * Washington Healthcare EMDM
 * Centered card layout for login and password recovery pages.
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = $pageTitle ?? 'Authentication';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo Helper::e($pageTitle); ?> — Washington Healthcare EMDM</title>
  <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/img/favicon.ico">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/forms.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/cards.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/alerts.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/mobile.css">
  <style>
    .auth-page {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      padding: var(--gap-section);
    }
    .auth-card {
      width: 100%;
      max-width: 420px;
      background: var(--white);
      border-radius: var(--card-radius);
      box-shadow: var(--shadow-lg);
      padding: var(--gap-section);
    }
    .auth-logo {
      text-align: center;
      margin-bottom: var(--gap-section);
    }
    .auth-logo-icon {
      width: 56px;
      height: 56px;
      background: var(--accent);
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-family: var(--font-heading);
      font-weight: 700;
      font-size: 20px;
      color: var(--white);
      margin-bottom: var(--gap-element);
    }
    .auth-logo h2 {
      font-size: 1.25rem;
      margin: 0;
    }
    .auth-logo p {
      font-size: 0.875rem;
      color: var(--text-muted);
      margin: 4px 0 0;
    }
    .auth-footer {
      text-align: center;
      margin-top: var(--gap-section);
      font-size: 0.8125rem;
      color: var(--text-muted);
    }
  </style>
  <script>
    window.BASE_URL = '<?php echo BASE_URL; ?>';
  </script>
</head>
<body>
  <div class="auth-page">
    <div class="auth-card">
      <div class="auth-logo">
        <div class="auth-logo-icon">WH</div>
        <h2>Washington Healthcare</h2>
        <p>Enterprise Master Data Management</p>
      </div>

      <?php echo $content ?? ''; ?>

      <div class="auth-footer">
        <p>&copy; <?php echo date('Y'); ?> Washington Healthcare PLC. All rights reserved.</p>
        <p>v<?php echo APP_VERSION; ?></p>
      </div>
    </div>
  </div>

  <?php echo Toast::render(); ?>

  <script src="<?php echo ASSETS_URL; ?>/js/app.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/alerts.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/validation.js"></script>
</body>
</html>
