<?php
/**
 * Training Dashboard
 * Washington Healthcare EMDM
 * Completion rates, overdue count, program catalog.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$totalPrograms = Database::fetchOne("SELECT COUNT(*) as cnt FROM training_records")['cnt'] ?? 0;
$completed = Database::fetchOne("SELECT COUNT(*) as cnt FROM training_records WHERE completion_status = 'completed'")['cnt'] ?? 0;
$overdue = Database::fetchOne("SELECT COUNT(*) as cnt FROM training_records WHERE due_date < CURDATE() AND completion_status != 'completed'")['cnt'] ?? 0;

$pageTitle = 'Training';
$pageDescription = 'Training programs and CME tracking.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Total Programs</span><div class="stat-card-icon primary">🎓</div></div>
      <div class="stat-card-value"><?php echo $totalPrograms; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Completed</span><div class="stat-card-icon success">✓</div></div>
      <div class="stat-card-value"><?php echo $completed; ?></div>
    </div>
  </div>
  <div class="col-4 col-md-12">
    <div class="stat-card">
      <div class="stat-card-header"><span class="stat-card-label">Overdue</span><div class="stat-card-icon danger">⏰</div></div>
      <div class="stat-card-value"><?php echo $overdue; ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Training Modules</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/training/programs.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">📚</div><h4>Programs</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/training/certifications.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🏆</div><h4>Certifications</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/training/cme_tracker.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">📊</div><h4>CME Tracker</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/training/renewals.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🔄</div><h4>Renewals</h4></a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
