<?php
/**
 * Self Service Dashboard
 * Washington Healthcare EMDM
 * Quick links to all self-service sections.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$user = Auth::user();
$employeeId = $user['employee_id'] ?? '';

$alertCount = Database::fetchOne("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0", [Auth::id()])['cnt'] ?? 0;

$pageTitle = 'Self Service';
$pageDescription = 'Manage your profile, payslips, leave, and more.';

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_profile.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">👤</div>
      <h4>My Profile</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">View and update your personal information.</p>
    </a>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_payslips.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">💰</div>
      <h4>My Payslips</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">Download and view your payslip history.</p>
    </a>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_leave.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">📅</div>
      <h4>My Leave</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">Apply for leave and check balances.</p>
    </a>
  </div>
</div>

<div class="row" style="margin-top:var(--gap-section);">
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_attendance.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">⏰</div>
      <h4>My Attendance</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">View your timesheet and shift schedule.</p>
    </a>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_documents.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">📄</div>
      <h4>My Documents</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">Access your uploaded documents.</p>
    </a>
  </div>
  <div class="col-4 col-md-6 col-sm-12">
    <a href="<?php echo BASE_URL . '/modules/self_service/my_certifications.php'; ?>" class="card" style="text-decoration:none;display:block;padding:var(--gap-section);">
      <div style="font-size:2.5rem;margin-bottom:var(--gap-element);">🏆</div>
      <h4>My Certifications</h4>
      <p style="color:var(--text-muted);font-size:0.875rem;">Track your licenses and certifications.</p>
    </a>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
