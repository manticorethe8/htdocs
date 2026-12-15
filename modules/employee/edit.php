<?php
/**
 * Edit Employee
 * Washington Healthcare EMDM
 * Edit any individual tab with save per section.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'employee_edit')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$employeeId = $_GET['id'] ?? '';
if (!$employeeId) {
    header('Location: ' . BASE_URL . '/modules/employee/index.php');
    exit;
}

$emp = Database::fetchOne("SELECT * FROM employees WHERE employee_id = ? LIMIT 1", [$employeeId]);
if (!$emp) {
    header('Location: ' . BASE_URL . '/modules/employee/index.php');
    exit;
}

// DEPT_HEAD check
if (!Auth::isMasterAdmin() && $role === 'DEPT_HEAD') {
    $headDept = Database::fetchOne("SELECT department_id FROM employees WHERE system_user_id = ? LIMIT 1", [Auth::id()]);
    if ($headDept && $emp['department_id'] != $headDept['department_id']) {
        header('HTTP/1.1 403 Forbidden');
        exit('Access denied.');
    }
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['section'] ?? '';
    $oldValues = $emp;
    $updates = [];
    $params = [];

    $sectionFields = [
        'personal' => ['first_name', 'last_name', 'middle_name', 'email', 'phone', 'date_of_birth', 'gender', 'nationality', 'marital_status', 'address', 'emergency_contact_name', 'emergency_contact_phone'],
        'employment' => ['department_id', 'job_title_id', 'job_grade_id', 'work_location_id', 'hire_date', 'contract_type', 'contract_end_date', 'probation_end_date'],
    ];

    $fields = $sectionFields[$section] ?? [];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? null;
        if ($value !== null && $value !== $emp[$field]) {
            $updates[] = "{$field} = ?";
            $params[] = $value;
        }
    }

    if (!empty($updates)) {
        try {
            $params[] = $employeeId;
            Database::query("UPDATE employees SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE employee_id = ?", $params);

            $newEmp = Database::fetchOne("SELECT * FROM employees WHERE employee_id = ? LIMIT 1", [$employeeId]);
            AuditTrail::log('employees', $employeeId, 'update', $oldValues, $newEmp);
            $success = 'Changes saved successfully.';
            $emp = $newEmp;
        } catch (PDOException $e) {
            $error = 'Failed to save changes: ' . $e->getMessage();
        }
    }
}

$departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
$jobTitles = Database::fetchAll("SELECT id, title_name FROM job_titles WHERE is_active = 1 ORDER BY title_name");
$jobGrades = Database::fetchAll("SELECT id, grade_name FROM job_grades WHERE is_active = 1 ORDER BY grade_level");
$workLocations = Database::fetchAll("SELECT id, location_name FROM work_locations WHERE is_active = 1 ORDER BY location_name");

$pageTitle = 'Edit Employee';
$pageDescription = 'Editing: ' . Helper::e($emp['first_name'] . ' ' . $emp['last_name']);

ob_start();
?>

<?php if ($success): ?><div class="inline-alert success"><?php echo Helper::e($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">Edit Personal Information</h3></div>
  <form method="POST">
    <input type="hidden" name="section" value="personal">
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">First Name</label>
          <input type="text" name="first_name" class="form-control" value="<?php echo Helper::e($emp['first_name']); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control" value="<?php echo Helper::e($emp['last_name']); ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?php echo Helper::e($emp['email']); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="tel" name="phone" class="form-control" value="<?php echo Helper::e($emp['phone'] ?? ''); ?>">
        </div>
      </div>
    </div>
    <div class="card-footer">
      <a href="<?php echo BASE_URL . '/modules/employee/view.php?id='; ?><?php echo urlencode($employeeId); ?>" class="btn btn-outline-primary">Cancel</a>
      <button type="submit" class="btn btn-primary" data-loading>Save Personal Info</button>
    </div>
  </form>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Edit Employment</h3></div>
  <form method="POST">
    <input type="hidden" name="section" value="employment">
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <?php foreach ($departments as $d): ?>
              <option value="<?php echo $d['id']; ?>" <?php echo $emp['department_id'] == $d['id'] ? 'selected' : ''; ?>><?php echo Helper::e($d['department_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Job Title</label>
          <select name="job_title_id" class="form-select">
            <?php foreach ($jobTitles as $jt): ?>
              <option value="<?php echo $jt['id']; ?>" <?php echo $emp['job_title_id'] == $jt['id'] ? 'selected' : ''; ?>><?php echo Helper::e($jt['title_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Job Grade</label>
          <select name="job_grade_id" class="form-select">
            <option value="">None</option>
            <?php foreach ($jobGrades as $jg): ?>
              <option value="<?php echo $jg['id']; ?>" <?php echo $emp['job_grade_id'] == $jg['id'] ? 'selected' : ''; ?>><?php echo Helper::e($jg['grade_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Work Location</label>
          <select name="work_location_id" class="form-select">
            <option value="">None</option>
            <?php foreach ($workLocations as $wl): ?>
              <option value="<?php echo $wl['id']; ?>" <?php echo $emp['work_location_id'] == $wl['id'] ? 'selected' : ''; ?>><?php echo Helper::e($wl['location_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary" data-loading>Save Employment Info</button>
    </div>
  </form>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
