<?php
/**
 * My Profile (Self Service)
 * Washington Healthcare EMDM
 * Read-only own profile with limited editable fields.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$user = Auth::user();
$employeeId = $user['employee_id'] ?? '';

if (!$employeeId) {
    Toast::error('No employee record linked.');
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$emp = Database::fetchOne(
    "SELECT e.*, d.department_name, jt.title_name FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN job_titles jt ON e.job_title_id = jt.id
     WHERE e.employee_id = ? LIMIT 1",
    [$employeeId]
);

$pageTitle = 'My Profile';
$pageDescription = 'Your employee profile.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Profile Information</h3></div>
  <div class="card-body">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Full Name</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['first_name'] . ' ' . $emp['father_name']); ?></div></div>
      <div class="form-group"><label class="form-label">Employee ID</label><div class="form-control" style="background:var(--bg-light);"><code><?php echo Helper::e($emp['employee_id']); ?></code></div></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Department</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['department_name'] ?? 'N/A'); ?></div></div>
      <div class="form-group"><label class="form-label">Job Title</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['title_name'] ?? 'N/A'); ?></div></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Email</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['email']); ?></div></div>
      <div class="form-group"><label class="form-label">Phone</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['phone'] ?? 'N/A'); ?></div></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Hire Date</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatDate($emp['hire_date']); ?></div></div>
      <div class="form-group"><label class="form-label">Status</label><div class="form-control" style="background:var(--bg-light);"><?php echo ucfirst(str_replace('_', ' ', $emp['employment_status'])); ?></div></div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
