<?php
/**
 * Compliance Dashboard
 * Washington Healthcare EMDM
 * Overall compliance rate, expiry heatmap, alert counts.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$expiredLicenses = Database::fetchOne("SELECT COUNT(*) as cnt FROM clinical_credentials WHERE expiry_date < CURDATE() AND is_active = 1")['cnt'] ?? 0;
$missingVaccinations = Database::fetchOne("SELECT COUNT(*) as cnt FROM compliance_health WHERE vaccination_mandatory = 1 AND vaccination_date IS NULL")['cnt'] ?? 0;
$overdueTB = Database::fetchOne("SELECT COUNT(*) as cnt FROM compliance_health WHERE tb_screening_date IS NULL OR DATEDIFF(CURDATE(), tb_screening_date) > 365")['cnt'] ?? 0;

$pageTitle = 'Compliance';
$pageDescription = 'Health, safety, and regulatory compliance tracking.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Expired Licenses</span><div class="stat-card-icon danger">🔴</div></div>
      <div class="stat-card-value"><?php echo $expiredLicenses; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Missing Vaccinations</span><div class="stat-card-icon warning">💉</div></div>
      <div class="stat-card-value"><?php echo $missingVaccinations; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Overdue TB Screening</span><div class="stat-card-icon danger">🫁</div></div>
      <div class="stat-card-value"><?php echo $overdueTB; ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Compliance Modules</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-4 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/compliance/vaccinations.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);">
          <div style="font-size:2rem;margin-bottom:var(--gap-element);">💉</div>
          <h4>Vaccinations</h4>
        </a>
      </div>
      <div class="col-4 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/compliance/health_records.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);">
          <div style="font-size:2rem;margin-bottom:var(--gap-element);">🏥</div>
          <h4>Health Records</h4>
        </a>
      </div>
      <div class="col-4 col-md-12">
        <a href="<?php echo BASE_URL . '/modules/compliance/background_check.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);">
          <div style="font-size:2rem;margin-bottom:var(--gap-element);">🔍</div>
          <h4>Background Checks</h4>
        </a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
