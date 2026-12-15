<?php
/**
 * Recruitment Dashboard
 * Washington Healthcare EMDM
 * Pipeline counts per stage across active postings.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$pageTitle = 'Recruitment';
$pageDescription = 'Job postings, applicants, and onboarding.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Recruitment Pipeline</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--primary);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Openings</div></div>
      </div>
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--secondary);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Applied</div></div>
      </div>
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--accent);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Screened</div></div>
      </div>
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--warning);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Interview</div></div>
      </div>
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--success);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Offered</div></div>
      </div>
      <div class="col-2 col-md-4 col-sm-6">
        <div class="card" style="text-align:center;padding:var(--gap-card);"><div style="font-size:1.5rem;font-weight:700;color:var(--danger);">0</div><div style="font-size:0.875rem;color:var(--text-muted);">Hired</div></div>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Recruitment Modules</h3></div>
  <div class="card-body">
    <div class="row">
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/recruitment/job_posting.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">📋</div><h4>Job Postings</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/recruitment/applicants.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">👥</div><h4>Applicants</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/recruitment/interview.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🎤</div><h4>Interviews</h4></a>
      </div>
      <div class="col-3 col-md-6 col-sm-12">
        <a href="<?php echo BASE_URL . '/modules/recruitment/onboarding.php'; ?>" class="card" style="text-decoration:none;display:block;text-align:center;padding:var(--gap-section);"><div style="font-size:2rem;margin-bottom:var(--gap-element);">🚀</div><h4>Onboarding</h4></a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
