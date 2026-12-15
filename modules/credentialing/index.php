<?php
/**
 * Credentialing Dashboard
 * Washington Healthcare EMDM
 * License expiry summary and credentialing overview.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$expired = Database::fetchOne("SELECT COUNT(*) as cnt FROM clinical_credentials WHERE expiry_date < CURDATE() AND is_active = 1")['cnt'] ?? 0;
$critical = Database::fetchOne("SELECT COUNT(*) as cnt FROM clinical_credentials WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND is_active = 1")['cnt'] ?? 0;
$warning = Database::fetchOne("SELECT COUNT(*) as cnt FROM clinical_credentials WHERE expiry_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 31 DAY) AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND is_active = 1")['cnt'] ?? 0;
$valid = Database::fetchOne("SELECT COUNT(*) as cnt FROM clinical_credentials WHERE expiry_date > DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND is_active = 1")['cnt'] ?? 0;

$pageTitle = 'Credentialing';
$pageDescription = 'Clinical credentials and license management.';

ob_start();
?>

<div class="row">
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Valid</span><div class="stat-card-icon success">✓</div></div>
      <div class="stat-card-value"><?php echo $valid; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Warning (31-90d)</span><div class="stat-card-icon warning">⚠️</div></div>
      <div class="stat-card-value"><?php echo $warning; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Critical (≤30d)</span><div class="stat-card-icon danger">🔴</div></div>
      <div class="stat-card-value"><?php echo $critical; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Expired</span><div class="stat-card-icon danger">✕</div></div>
      <div class="stat-card-value"><?php echo $expired; ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header">
    <h3 class="card-header-title">License Registry</h3>
    <a href="<?php echo BASE_URL . '/modules/credentialing/licenses.php'; ?>" class="btn btn-primary">Manage Licenses</a>
  </div>
  <div class="card-body">
    <p style="color:var(--text-muted);">Use the License Registry to view, add, and manage all clinical licenses.</p>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
