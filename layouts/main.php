<?php


require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';

// Ensure authentication
Auth::requireAuth();

$user = Auth::user();
$isMasterAdmin = Auth::isMasterAdmin();
$effectivePerms = RBAC::getEffectivePermissions();
$alertCounts = AlertEngine::getAlertCounts();

$pageTitle = $pageTitle ?? 'Washington Healthcare';
$pageDescription = $pageDescription ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo htmlspecialchars(SessionManager::get('csrf_token') ?? ''); ?>">
  <title><?php echo Helper::e($pageTitle); ?></title>
  <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/img/favicon.ico">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/sidebar.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/forms.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/cards.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/tables.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/alerts.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/mobile.css">
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/common.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.3/chart.umd.min.js"></script>
  <script>
    window.BASE_URL = '<?php echo BASE_URL; ?>';
  </script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
  <div class="page-wrapper">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div id="mainContent" class="main-content">
      <?php include __DIR__ . '/partials/topbar.php'; ?>
      <?php include __DIR__ . '/partials/alerts_banner.php'; ?>
      <?php include __DIR__ . '/partials/breadcrumb.php'; ?>

      <main class="content-area">
        <div class="page-header d-flex justify-between align-center flex-wrap">
         <!-- <div>
            <h1><?php echo Helper::e($pageTitle); ?></h1>
            <?php if ($pageDescription): ?>
              <p class="page-description"><?php echo Helper::e($pageDescription); ?></p>
            <?php endif; ?>
          </div>-->
          <?php if (!empty($pageActions)): ?>
            <div class="page-actions d-flex gap-sm">
              <?php echo $pageActions; ?>
            </div>
          <?php endif; ?>
        </div>

        <?php echo $content ?? ''; ?>
      </main>

      <?php include __DIR__ . '/partials/footer.php'; ?>
    </div>
  </div>

  <?php include __DIR__ . '/partials/modal_base.php'; ?>

  <?php echo Toast::render(); ?>

  <script src="<?php echo ASSETS_URL; ?>/js/app.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/sidebar.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/forms.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/validation.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/alerts.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/tables.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/search.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/charts.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/common.js"></script>
  <script src="<?php echo ASSETS_URL; ?>/js/permission_matrix.js"></script>
</body>
</html>
