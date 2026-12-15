<?php
/**
 * EMR Integration Dashboard
 * Washington Healthcare EMDM
 * Sync status, last sync time, error count.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$pendingSync = Database::fetchOne("SELECT COUNT(*) as cnt FROM emr_sync_log WHERE status = 'pending'")['cnt'] ?? 0;
$successSync = Database::fetchOne("SELECT COUNT(*) as cnt FROM emr_sync_log WHERE status = 'success'")['cnt'] ?? 0;
$failedSync = Database::fetchOne("SELECT COUNT(*) as cnt FROM emr_sync_log WHERE status = 'failed'")['cnt'] ?? 0;
$lastSync = Database::fetchOne("SELECT MAX(attempted_at) as last_sync FROM emr_sync_log");

$pageTitle = 'EMR Integration';
$pageDescription = 'Electronic Medical Records integration management.';

ob_start();
?>

<div class="row">
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Pending</span><div class="stat-card-icon warning">⏳</div></div>
      <div class="stat-card-value"><?php echo $pendingSync; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Success</span><div class="stat-card-icon success">✓</div></div>
      <div class="stat-card-value"><?php echo $successSync; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Failed</span><div class="stat-card-icon danger">✕</div></div>
      <div class="stat-card-value"><?php echo $failedSync; ?></div>
    </div>
  </div>
  <div class="col-3 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Last Sync</span><div class="stat-card-icon secondary">🕐</div></div>
      <div class="stat-card-value" style="font-size:1.25rem;"><?php echo $lastSync['last_sync'] ? Helper::timeAgo($lastSync['last_sync']) : 'Never'; ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">EMR Modules</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/emr/sync.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🔄</div><h4>Sync</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/emr/mapping.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🔗</div><h4>Field Mapping</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/emr/suspension.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🚫</div><h4>Suspension</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/emr/provider_registry.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🏥</div><h4>Provider Registry</h4></a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
