<?php
/**
 * View Employee Profile
 * Washington Healthcare EMDM
 * Full tabbed profile with all 10 sections in read-only mode.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$employeeId = $_GET['id'] ?? '';
if (!$employeeId) {
    header('Location: ' . BASE_URL . '/modules/employee/index.php');
    exit;
}

try {
    $emp = Database::fetchOne(
        "SELECT e.*, d.department_name, jt.title_name, jg.grade_name, wl.location_name,
                lm.first_name as lm_first_name, lm.last_name as lm_last_name
         FROM employees e
         LEFT JOIN departments d ON e.department_id = d.id
         LEFT JOIN job_titles jt ON e.job_title_id = jt.id
         LEFT JOIN job_grades jg ON e.job_grade_id = jg.id
         LEFT JOIN work_locations wl ON e.work_location_id = wl.id
         LEFT JOIN employees lm ON e.line_manager_id = lm.employee_id
         WHERE e.employee_id = ?
         LIMIT 1",
        [$employeeId]
    );

    if (!$emp) {
        header('Location: ' . BASE_URL . '/modules/employee/index.php');
        exit;
    }

    // RBAC check for DEPT_HEAD
    $role = Auth::role();
    if (!Auth::isMasterAdmin() && $role === 'DEPT_HEAD') {
        $headDept = Database::fetchOne("SELECT department_id FROM employees WHERE system_user_id = ? LIMIT 1", [Auth::id()]);
        if ($headDept && $emp['department_id'] != $headDept['department_id']) {
            header('HTTP/1.1 403 Forbidden');
            exit('Access denied.');
        }
    }

    $payroll = Database::fetchOne("SELECT * FROM employee_payroll WHERE employee_id = ?", [$employeeId]);
    $licenses = Database::fetchAll("SELECT * FROM clinical_credentials WHERE employee_id = ? AND is_active = 1", [$employeeId]);
    $compliance = Database::fetchOne("SELECT * FROM compliance_health WHERE employee_id = ?", [$employeeId]);
    $documents = Database::fetchAll("SELECT * FROM employee_documents WHERE employee_id = ? AND is_active = 1 ORDER BY upload_date DESC", [$employeeId]);
    $history = Database::fetchAll("SELECT * FROM employee_history WHERE employee_id = ? ORDER BY change_date DESC LIMIT 20", [$employeeId]);

    $age = Helper::age($emp['date_of_birth']);
    $yearsOfService = Helper::dateDiff($emp['hire_date'], date('Y-m-d'));
    $profileCompletion = $emp['profile_completion_pct'] ?? 0;
} catch (PDOException $e) {
    error_log("[VIEW EMPLOYEE ERROR] " . $e->getMessage());
    $emp = null;
}

$pageTitle = 'Employee Profile';
$pageDescription = Helper::e($emp['first_name'] . ' ' . $emp['last_name']);

ob_start();
?>

<div class="row">
  <div class="col-4 col-md-12">
    <div class="profile-card">
      <div class="profile-card-cover"></div>
      <div class="profile-card-avatar">
        <?php echo strtoupper(substr($emp['first_name'], 0, 1) . substr($emp['last_name'], 0, 1)); ?>
      </div>
      <div class="profile-card-body">
        <div class="profile-card-name"><?php echo Helper::e($emp['first_name'] . ' ' . $emp['last_name']); ?></div>
        <div class="profile-card-role"><?php echo Helper::e($emp['title_name'] ?? 'N/A'); ?></div>
        <div style="margin-top:var(--gap-element);">
          <span class="badge badge-success"><?php echo ucfirst(str_replace('_', ' ', $emp['employment_status'])); ?></span>
        </div>
        <div style="margin-top:var(--gap-card);text-align:left;font-size:0.875rem;">
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);"><span style="color:var(--text-muted);">ID</span><span><code><?php echo Helper::e($emp['employee_id']); ?></code></span></div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);"><span style="color:var(--text-muted);">Department</span><span><?php echo Helper::e($emp['department_name'] ?? 'N/A'); ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);"><span style="color:var(--text-muted);">Age</span><span><?php echo $age ?? 'N/A'; ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border);"><span style="color:var(--text-muted);">Years of Service</span><span><?php echo $yearsOfService ? round($yearsOfService / 365, 1) : 'N/A'; ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:6px 0;"><span style="color:var(--text-muted);">Profile Completion</span><span><?php echo $profileCompletion; ?>%</span></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-8 col-md-12">
    <div class="card">
      <div class="card-header" style="display:flex;gap:var(--gap-element);overflow-x:auto;">
        <button class="btn btn-sm btn-primary tab-btn" data-tab="personal">Personal</button>
        <button class="btn btn-sm btn-outline-primary tab-btn" data-tab="employment">Employment</button>
        <button class="btn btn-sm btn-outline-primary tab-btn" data-tab="clinical">Clinical</button>
        <button class="btn btn-sm btn-outline-primary tab-btn" data-tab="payroll">Payroll</button>
        <button class="btn btn-sm btn-outline-primary tab-btn" data-tab="compliance">Compliance</button>
        <button class="btn btn-sm btn-outline-primary tab-btn" data-tab="documents">Documents</button>
      </div>
      <div class="card-body">
        <div id="tab-personal" class="tab-content">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Full Name</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['first_name'] . ' ' . ($emp['middle_name'] ?? '') . ' ' . $emp['last_name']); ?></div></div>
            <div class="form-group"><label class="form-label">Email</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['email']); ?></div></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Phone</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['phone'] ?? 'N/A'); ?></div></div>
            <div class="form-group"><label class="form-label">Date of Birth</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatDate($emp['date_of_birth']); ?></div></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Gender</label><div class="form-control" style="background:var(--bg-light);"><?php echo ucfirst($emp['gender'] ?? 'N/A'); ?></div></div>
            <div class="form-group"><label class="form-label">Nationality</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['nationality'] ?? 'N/A'); ?></div></div>
          </div>
          <div class="form-group"><label class="form-label">Address</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['address'] ?? 'N/A'); ?></div></div>
        </div>

        <div id="tab-employment" class="tab-content" style="display:none;">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Department</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['department_name'] ?? 'N/A'); ?></div></div>
            <div class="form-group"><label class="form-label">Job Title</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['title_name'] ?? 'N/A'); ?></div></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Grade</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['grade_name'] ?? 'N/A'); ?></div></div>
            <div class="form-group"><label class="form-label">Location</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($emp['location_name'] ?? 'N/A'); ?></div></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Hire Date</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatDate($emp['hire_date']); ?></div></div>
            <div class="form-group"><label class="form-label">Contract Type</label><div class="form-control" style="background:var(--bg-light);"><?php echo ucfirst(str_replace('_', ' ', $emp['contract_type'])); ?></div></div>
          </div>
          <div class="form-group"><label class="form-label">Line Manager</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e(($emp['lm_first_name'] ?? '') . ' ' . ($emp['lm_last_name'] ?? 'N/A')); ?></div></div>
        </div>

        <div id="tab-clinical" class="tab-content" style="display:none;">
          <?php if (empty($licenses)): ?>
            <div class="empty-state"><div class="empty-state-icon">🏥</div><div class="empty-state-title">No Licenses</div></div>
          <?php else: ?>
            <table class="data-table">
              <thead><tr><th>Type</th><th>Number</th><th>Issuing Body</th><th>Expiry</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($licenses as $lic): ?>
                  <tr>
                    <td><?php echo Helper::e($lic['license_type']); ?></td>
                    <td><?php echo Helper::e($lic['license_number']); ?></td>
                    <td><?php echo Helper::e($lic['issuing_body']); ?></td>
                    <td><?php echo Helper::formatDate($lic['expiry_date']); ?></td>
                    <td><span class="badge <?php echo $lic['expiry_date'] > date('Y-m-d') ? 'badge-success' : 'badge-danger'; ?>"><?php echo $lic['expiry_date'] > date('Y-m-d') ? 'Valid' : 'Expired'; ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>

        <div id="tab-payroll" class="tab-content" style="display:none;">
          <?php if (!$payroll): ?>
            <div class="empty-state"><div class="empty-state-icon">💰</div><div class="empty-state-title">No Payroll Data</div></div>
          <?php else: ?>
            <div class="form-row">
              <div class="form-group"><label class="form-label">Basic Salary</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatMoney($payroll['basic_salary'], $payroll['currency']); ?></div></div>
              <div class="form-group"><label class="form-label">Bank</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($payroll['bank_name'] ?? 'N/A'); ?></div></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label class="form-label">Account Number</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($payroll['bank_account_number'] ?? 'N/A'); ?></div></div>
              <div class="form-group"><label class="form-label">Pension Number</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($payroll['pension_number'] ?? 'N/A'); ?></div></div>
            </div>
          <?php endif; ?>
        </div>

        <div id="tab-compliance" class="tab-content" style="display:none;">
          <?php if (!$compliance): ?>
            <div class="empty-state"><div class="empty-state-icon">✅</div><div class="empty-state-title">No Compliance Data</div></div>
          <?php else: ?>
            <div class="form-row">
              <div class="form-group"><label class="form-label">Vaccination</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::e($compliance['vaccination_name'] ?? 'N/A'); ?> (<?php echo Helper::formatDate($compliance['vaccination_date']); ?>)</div></div>
              <div class="form-group"><label class="form-label">TB Screening</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatDate($compliance['tb_screening_date']); ?></div></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label class="form-label">Medical Fitness Expiry</label><div class="form-control" style="background:var(--bg-light);"><?php echo Helper::formatDate($compliance['medical_fitness_expiry_date']); ?></div></div>
              <div class="form-group"><label class="form-label">Background Check</label><div class="form-control" style="background:var(--bg-light);"><?php echo ucfirst($compliance['background_check_status']); ?></div></div>
            </div>
          <?php endif; ?>
        </div>

        <div id="tab-documents" class="tab-content" style="display:none;">
          <?php if (empty($documents)): ?>
            <div class="empty-state"><div class="empty-state-icon">📄</div><div class="empty-state-title">No Documents</div></div>
          <?php else: ?>
            <table class="data-table">
              <thead><tr><th>Type</th><th>File</th><th>Date</th></tr></thead>
              <tbody>
                <?php foreach ($documents as $doc): ?>
                  <tr>
                    <td><span class="badge badge-light"><?php echo ucfirst($doc['document_type']); ?></span></td>
                    <td><?php echo Helper::e($doc['file_name']); ?></td>
                    <td><?php echo Helper::formatDateTime($doc['upload_date']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- History -->
    <div class="card" style="margin-top:var(--gap-section);">
      <div class="card-header"><h3 class="card-header-title">Change History</h3></div>
      <div class="card-body" style="padding:0;">
        <table class="data-table">
          <thead><tr><th>Field</th><th>Old Value</th><th>New Value</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><?php echo Helper::e($h['field_name']); ?></td>
                <td><?php echo Helper::e(Helper::truncate($h['old_value'] ?? '', 40)); ?></td>
                <td><?php echo Helper::e(Helper::truncate($h['new_value'] ?? '', 40)); ?></td>
                <td><?php echo Helper::timeAgo($h['change_date']); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($history)): ?>
              <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No history records.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.replace('btn-primary', 'btn-outline-primary'));
    btn.classList.replace('btn-outline-primary', 'btn-primary');
    document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
    document.getElementById('tab-' + btn.dataset.tab).style.display = 'block';
  });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
