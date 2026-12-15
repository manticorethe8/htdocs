<?php
/**
 * Performance Dashboard
 * Washington Healthcare EMDM
 * Active cycle status, completion rate, score distribution.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$pageTitle = 'Performance';
$pageDescription = 'Performance management and appraisals.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Performance Management</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/performance/kpi.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🎯</div><h4>KPI Library</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/performance/evaluation.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">📝</div><h4>Evaluations</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/performance/review.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">👁️</div><h4>Reviews</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/performance/reports.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">📈</div><h4>Reports</h4></a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
