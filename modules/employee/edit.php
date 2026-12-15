<?php
/**
 * Edit Employee
 * Washington Healthcare EMDM
 * Edit any individual tab with save per section.
 *
 * Module 1 sections:
 *   personal  — 1.1 Identity + 1.2 Contact & Address (scalars)
 *   family    — 1.3 Family & Authorized Dependents (HR personnel only)
 *   emergency — 1.4 Emergency Contact (primary + additional, repeatable)
 *   education — 1.5 Education & Qualifications (+ languages + training)
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'employee_edit')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

// Module 1 schema (extends the existing database — idempotent).
Module1::ensureSchema();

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

// Sensitive family information (spouse + dependents) is restricted to
// authorized HR personnel (spec 1.3).
$canViewFamily = Auth::isMasterAdmin() || $role === 'HR_DIRECTOR';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['section'] ?? '';
    $allowedSections = ['personal', 'employment', 'family', 'emergency', 'education'];

    if (!in_array($section, $allowedSections, true)) {
        $error = 'Unknown form section.';
    } elseif ($section === 'family' && !$canViewFamily) {
        header('HTTP/1.1 403 Forbidden');
        exit('Access denied.');
    } else {
        $sectionData = $_POST;
        $oldValues = $emp;
        $updates = [];
        $params = [];

        $sectionFields = [
            'personal' => [
                'title', 'first_name', 'last_name', 'middle_name', 'father_name', 'grandfather_name',
                'amharic_full_name', 'gender', 'date_of_birth', 'place_of_birth', 'marital_status',
                'nationality', 'national_id', 'passport_number', 'passport_expiry_date',
                'work_permit_number', 'work_permit_expiry_date',
                'email', 'work_email', 'phone', 'residential_region', 'zone_subcity', 'woreda',
                'house_number', 'address',
            ],
            'employment' => ['department_id', 'job_title_id', 'job_grade_id', 'work_location_id', 'hire_date', 'contract_type', 'contract_end_date', 'probation_end_date'],
            'family' => ['spouse_full_name', 'spouse_date_of_birth'],
            'emergency' => ['emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone', 'emergency_contact_alternate_phone', 'emergency_contact_address'],
            'education' => ['highest_qualification_level'],
        ];

        // Fields where an empty string must be stored as NULL.
        $nullable = Module1::nullableFields();
        // NOT NULL text fields that must never be blank.
        $neverEmpty = ['first_name', 'last_name', 'hire_date'];

        // ── Module 1: equivalency/COC document uploads (education) ──
        if ($section === 'education' && isset($_FILES['equivalency_doc']) && is_array($_FILES['equivalency_doc']['name'] ?? null)) {
            $eduRows = is_array($sectionData['education'] ?? null) ? $sectionData['education'] : [];
            $eduKeys = array_keys($eduRows);
            foreach ($_FILES['equivalency_doc']['name'] as $j => $origName) {
                $fErr = (int)($_FILES['equivalency_doc']['error'][$j] ?? UPLOAD_ERR_NO_FILE);
                if ($origName === '' || $fErr === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($fErr !== UPLOAD_ERR_OK) {
                    $error = 'Equivalency/COC document upload failed.';
                    break;
                }
                $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                    $error = 'Equivalency/COC document must be a PDF, JPG or PNG file.';
                    break;
                }
                if ((int)$_FILES['equivalency_doc']['size'][$j] > MAX_UPLOAD_SIZE_BYTES) {
                    $error = 'Equivalency/COC document must not exceed ' . (MAX_UPLOAD_SIZE_BYTES / 1024 / 1024) . ' MB.';
                    break;
                }
                $eduKey = $eduKeys[$j] ?? $j;
                if (!isset($eduRows[$eduKey]) || !is_array($eduRows[$eduKey])) {
                    $eduRows[$eduKey] = [];
                }
                $dir = UPLOADS_PATH . '/employees/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $fname = 'equi_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['equivalency_doc']['tmp_name'][$j], $dir . $fname)) {
                    $eduRows[$eduKey]['equivalency_document_path'] = 'uploads/employees/' . $fname;
                }
            }
            $sectionData['education'] = $eduRows;
        }

        // ── Module 1 validation for the posted section ──
        if (!$error) {
            $m1Errors = Module1::validateEditSection($section, $sectionData, $emp);
            if ($m1Errors) {
                $error = Module1::formatErrors($m1Errors);
            }
        }

        // ── Build scalar updates ──
        $fields = $sectionFields[$section] ?? [];
        foreach ($fields as $field) {
            if ($error) break;
            $value = $sectionData[$field] ?? null;
            if ($value === null) {
                continue; // not posted → leave unchanged
            }
            if (!is_string($value)) {
                continue;
            }
            $value = trim($value);
            if (in_array($field, $neverEmpty, true) && $value === '') {
                $error = ucfirst(str_replace('_', ' ', $field)) . ' cannot be empty.';
                break;
            }
            if ($value === '' && in_array($field, $nullable, true)) {
                $value = null;
            }
            if ($value !== ($emp[$field] ?? null)) {
                $updates[] = "{$field} = ?";
                $params[] = $value;
            }
        }

        // Spouse fields are conditional on married status (spec 1.3).
        if (!$error && $section === 'family' && ($emp['marital_status'] ?? '') !== 'married') {
            $updates = [];
            $params = [];
            if (!empty($emp['spouse_full_name']) || !empty($emp['spouse_date_of_birth'])) {
                $updates[] = 'spouse_full_name = ?';
                $params[] = null;
                $updates[] = 'spouse_date_of_birth = ?';
                $params[] = null;
            }
        }
        // Changing marital status away from married (or clearing it) clears the spouse fields.
        if (!$error && $section === 'personal' && array_key_exists('marital_status', $sectionData)
            && $sectionData['marital_status'] !== 'married'
            && (!empty($emp['spouse_full_name']) || !empty($emp['spouse_date_of_birth']))) {
            $updates[] = 'spouse_full_name = ?';
            $params[] = null;
            $updates[] = 'spouse_date_of_birth = ?';
            $params[] = null;
        }

        // ── Employee photograph (spec 1.1 — required) ──
        if (!$error && $section === 'personal' && !empty($_FILES['photo']['tmp_name'])) {
            $ext = strtolower(pathinfo((string)$_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && (int)$_FILES['photo']['size'] <= MAX_UPLOAD_SIZE_BYTES) {
                $dir = UPLOADS_PATH . '/employees/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $fname = 'emp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
                    $updates[] = 'photo_path = ?';
                    $params[] = 'uploads/employees/' . $fname;
                }
            }
        }

        if (!$error && (count($updates) > 0 || in_array($section, ['family', 'emergency', 'education'], true))) {
            try {
                Database::beginTransaction();

                if (count($updates) > 0) {
                    $params[] = $employeeId;
                    Database::query(
                        "UPDATE employees SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE employee_id = ?",
                        $params
                    );
                }

                // Repeatable child sections (replace-all per section).
                if ($section === 'family') {
                    Module1::saveDependents($employeeId, is_array($sectionData['dependents'] ?? null) ? $sectionData['dependents'] : []);
                } elseif ($section === 'emergency') {
                    Module1::saveEmergencyContacts($employeeId, is_array($sectionData['emergency_contacts'] ?? null) ? $sectionData['emergency_contacts'] : []);
                } elseif ($section === 'education') {
                    Module1::saveEducation($employeeId, is_array($sectionData['education'] ?? null) ? $sectionData['education'] : []);
                    Module1::saveLanguages($employeeId, is_array($sectionData['languages'] ?? null) ? $sectionData['languages'] : []);
                    Module1::saveTrainings($employeeId, is_array($sectionData['trainings'] ?? null) ? $sectionData['trainings'] : []);
                }

                Database::commit();

                $newEmp = Database::fetchOne("SELECT * FROM employees WHERE employee_id = ? LIMIT 1", [$employeeId]);
                AuditTrail::log('employees', $employeeId, 'update', $oldValues, $newEmp);
                $success = 'Changes saved successfully.';
                $emp = $newEmp;
            } catch (PDOException $e) {
                if (Database::inTransaction()) {
                    Database::rollback();
                }
                error_log('[EMPLOYEE EDIT ERROR] ' . $e->getMessage());
                $error = 'Failed to save changes. Please check all fields and try again.';
                if (APP_DEBUG) {
                    $error .= ' (' . $e->getMessage() . ')';
                }
            }
        }
    }
}

$departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
$jobTitles = Database::fetchAll("SELECT id, title_name FROM job_titles WHERE is_active = 1 ORDER BY title_name");
$jobGrades = Database::fetchAll("SELECT id, grade_name FROM job_grades WHERE is_active = 1 ORDER BY grade_level");
$workLocations = Database::fetchAll("SELECT id, location_name FROM work_locations WHERE is_active = 1 ORDER BY location_name");

// Module 1 — repeatable section data (fetched after save so the render is fresh).
$deps  = Database::fetchAll('SELECT * FROM employee_dependents WHERE employee_id = ? ORDER BY id', [$employeeId]);
$edus  = Database::fetchAll('SELECT * FROM employee_education WHERE employee_id = ? ORDER BY id', [$employeeId]);
$langs = Database::fetchAll('SELECT * FROM employee_languages WHERE employee_id = ? ORDER BY id', [$employeeId]);
$emgs  = Database::fetchAll('SELECT * FROM employee_emergency_contacts WHERE employee_id = ? ORDER BY id', [$employeeId]);
$trns  = Database::fetchAll(
    "SELECT program_name, program_category, provider, start_date AS date
     FROM training_records
     WHERE employee_id = ? AND module1_entry = 1
     ORDER BY start_date DESC, id DESC",
    [$employeeId]
);

$isForeignNat = Module1::isForeignNationality((string)($emp['nationality'] ?? ''));
$isMarried    = ($emp['marital_status'] ?? '') === 'married';
$yearNow      = (int)date('Y');

$pageTitle = 'Edit Employee';
$pageDescription = 'Editing: ' . Helper::e($emp['first_name'] . ' ' . $emp['last_name']);

ob_start();
?>

<?php if ($success): ?><div class="inline-alert success"><?php echo Helper::e($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>

<!-- ═══════════ MODULE 1 · PERSONAL (1.1 + 1.2) ═══════════ -->
<div class="card">
  <div class="card-header"><h3 class="card-header-title">Personal Information <span style="font-weight:400;font-size:0.8rem;color:var(--text-muted);">Module 1 · Identity &amp; Contact</span></h3></div>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="section" value="personal">
    <div class="card-body">

      <div class="m1-section-title">1.1 Identity</div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Title</label>
          <select name="title" class="form-select">
            <?php echo Module1::optionsHtml(Module1::titles(), (string)($emp['title'] ?? ''), 'Select...'); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">First Name <span class="required">*</span></label>
          <input type="text" name="first_name" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['first_name']); ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Father's Name <span class="required">*</span></label>
          <input type="text" name="father_name" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['father_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Grandfather's Name <span class="required">*</span></label>
          <input type="text" name="grandfather_name" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['grandfather_name'] ?? ''); ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Last Name <span class="required">*</span></label>
          <input type="text" name="last_name" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['last_name']); ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Middle Name</label>
          <input type="text" name="middle_name" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['middle_name'] ?? ''); ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Full Name in Amharic (Local Script)</label>
        <input type="text" name="amharic_full_name" class="form-control" lang="am" maxlength="100" value="<?php echo Helper::e($emp['amharic_full_name'] ?? ''); ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Gender <span class="required">*</span></label>
          <select name="gender" class="form-select" required>
            <option value="">Select...</option>
            <?php echo Module1::optionsHtml(Module1::genders(), (string)($emp['gender'] ?? ''), ''); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth <span class="required">*</span></label>
          <input type="date" name="date_of_birth" class="form-control" value="<?php echo Helper::e($emp['date_of_birth'] ?? ''); ?>" required>
          <div class="form-hint">Employee must be at least 18 years old.</div>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Place of Birth (City/Town)</label>
          <input type="text" name="place_of_birth" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['place_of_birth'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Marital Status <span class="required">*</span></label>
          <select name="marital_status" id="marital_status" class="form-select" required>
            <option value="">Select...</option>
            <?php echo Module1::optionsHtml(Module1::maritalStatuses(), (string)($emp['marital_status'] ?? ''), ''); ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nationality <span class="required">*</span></label>
          <select name="nationality" id="nationality" class="form-select" required>
            <option value="">Select...</option>
            <?php echo Module1::optionsHtml(Module1::nationalities(), (string)($emp['nationality'] ?? ''), ''); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">National ID — Fayda / Kebele ID <span class="required">*</span></label>
          <input type="text" name="national_id" class="form-control" maxlength="50" pattern="[0-9]{6,16}" value="<?php echo Helper::e($emp['national_id'] ?? ''); ?>" required>
          <div class="form-hint">Digits only — Fayda ID is 16 digits. Must be unique per employee.</div>
        </div>
      </div>

      <!-- Foreign nationals only (conditional) -->
      <div class="m1-foreign-block" style="display:<?php echo $isForeignNat ? '' : 'none'; ?>;">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Passport Number</label>
            <input type="text" name="passport_number" class="form-control" maxlength="30" value="<?php echo Helper::e($emp['passport_number'] ?? ''); ?>">
            <div class="form-hint">Required for foreign nationals.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Passport Expiry Date</label>
            <input type="date" name="passport_expiry_date" class="form-control" value="<?php echo Helper::e($emp['passport_expiry_date'] ?? ''); ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Work Permit / Residence Permit Number</label>
            <input type="text" name="work_permit_number" class="form-control" maxlength="50" value="<?php echo Helper::e($emp['work_permit_number'] ?? ''); ?>">
            <div class="form-hint">Required for foreign nationals.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Work Permit Expiry Date</label>
            <input type="date" name="work_permit_expiry_date" class="form-control" value="<?php echo Helper::e($emp['work_permit_expiry_date'] ?? ''); ?>">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Employee Photograph <span class="required">*</span></label>
        <div class="form-file">
          <input type="file" name="photo" class="form-file-input" accept="image/jpeg,image/png">
          <div class="form-file-label"><?php echo !empty($emp['photo_path']) ? '✓ Photo on file — choose a file to replace' : '📁 Upload photo (JPG/PNG)'; ?></div>
        </div>
        <?php if (!empty($emp['photo_path'])): ?>
          <img id="m1-photo-preview" class="m1-photo-img" src="<?php echo Helper::e(BASE_URL . '/' . $emp['photo_path']); ?>" alt="Employee photo">
        <?php else: ?>
          <img id="m1-photo-preview" class="m1-photo-img" style="display:none;" alt="Employee photo">
        <?php endif; ?>
      </div>

      <div class="m1-section-title" style="margin-top:var(--gap-card);">1.2 Contact &amp; Address</div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Mobile Phone Number <span class="required">*</span></label>
          <input type="tel" name="phone" class="form-control" maxlength="20" value="<?php echo Helper::e($emp['phone'] ?? ''); ?>" required>
          <div class="form-hint">e.g. 09XXXXXXXX or +2519XXXXXXXX.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Personal Email Address <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['email']); ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Work Email Address</label>
          <input type="email" name="work_email" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['work_email'] ?? ''); ?>">
          <div class="form-hint">Required for office-based employees.</div>
        </div>
        <div class="form-group">
          <label class="form-label">House Number <span class="required">*</span></label>
          <input type="text" name="house_number" class="form-control" maxlength="30" value="<?php echo Helper::e($emp['house_number'] ?? ''); ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Residential Region <span class="required">*</span></label>
          <select name="residential_region" id="residential_region" class="form-select" required>
            <option value="">Select...</option>
            <?php echo Module1::optionsHtml(Module1::regions(), (string)($emp['residential_region'] ?? ''), ''); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Zone / Sub-city <span class="required">*</span></label>
          <input type="text" name="zone_subcity" id="zone_subcity" class="form-control" list="m1-zone-list" maxlength="100" value="<?php echo Helper::e($emp['zone_subcity'] ?? ''); ?>" required>
          <div class="form-hint">Suggestions depend on the selected region.</div>
          <datalist id="m1-zone-list"></datalist>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Woreda <span class="required">*</span></label>
          <input type="text" name="woreda" id="woreda" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['woreda'] ?? ''); ?>" required>
          <div class="form-hint">Depends on the selected zone.</div>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Permanent Address</label>
        <textarea name="address" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($emp['address'] ?? ''); ?></textarea>
        <div class="form-hint">Optional — permanent/home address, separate from the residential address above.</div>
      </div>

    </div>
    <div class="card-footer">
      <a href="<?php echo BASE_URL . '/modules/employee/view.php?id='; ?><?php echo urlencode($employeeId); ?>" class="btn btn-outline-primary">Cancel</a>
      <button type="submit" class="btn btn-primary" data-loading>Save Personal Info</button>
    </div>
  </form>
</div>

<?php if ($canViewFamily): ?>
<!-- ═══════════ MODULE 1 · FAMILY (1.3) — HR ONLY ═══════════ -->
<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Family &amp; Authorized Dependents <span style="font-weight:400;font-size:0.8rem;color:var(--text-muted);">Module 1 · restricted to HR personnel</span></h3></div>
  <form method="POST">
    <input type="hidden" name="section" value="family">
    <div class="card-body">

      <div class="m1-spouse-block" style="display:<?php echo $isMarried ? '' : 'none'; ?>;">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Spouse Full Name</label>
            <input type="text" name="spouse_full_name" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['spouse_full_name'] ?? ''); ?>">
            <div class="form-hint">Required when Marital Status is Married.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Spouse Date of Birth</label>
            <input type="date" name="spouse_date_of_birth" class="form-control" value="<?php echo Helper::e($emp['spouse_date_of_birth'] ?? ''); ?>">
          </div>
        </div>
      </div>
      <p class="form-hint" id="m1-spouse-note" style="display:<?php echo $isMarried ? 'none' : 'block'; ?>;">Spouse fields appear when Marital Status is Married (Personal Information section).</p>

      <label class="form-label" style="margin-top:var(--gap-card);display:block;">Dependents</label>
      <div class="m1-repeat-wrap">
        <div id="m1-dependents" data-m1-rows data-m1-label="Dependent">
          <?php $i = 0; foreach ($deps as $dep): ?>
            <div class="m1-repeat-row">
              <div class="m1-repeat-head">
                <span class="m1-row-title">Dependent #<?php echo $i + 1; ?></span>
                <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Full Name <span class="required">*</span></label>
                  <input type="text" name="dependents[<?php echo $i; ?>][full_name]" class="form-control" maxlength="100" value="<?php echo Helper::e($dep['full_name']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Date of Birth <span class="required">*</span></label>
                  <input type="date" name="dependents[<?php echo $i; ?>][date_of_birth]" class="form-control" value="<?php echo Helper::e($dep['date_of_birth'] ?? ''); ?>">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Relationship to Employee</label>
                  <select name="dependents[<?php echo $i; ?>][relationship]" class="form-select">
                    <?php echo Module1::optionsHtml(Module1::dependentRelationships(), (string)($dep['relationship'] ?? ''), 'Select...'); ?>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Eligible for Employee Benefits <span class="required">*</span></label>
                  <select name="dependents[<?php echo $i; ?>][eligible_for_benefits]" class="form-select" data-m1-eligible>
                    <option value="no" <?php echo (int)($dep['eligible_for_benefits'] ?? 0) === 0 ? 'selected' : ''; ?>>No</option>
                    <option value="yes" <?php echo (int)($dep['eligible_for_benefits'] ?? 0) === 1 ? 'selected' : ''; ?>>Yes</option>
                  </select>
                </div>
              </div>
              <?php
              $depBenefits = [];
              if (!empty($dep['benefit_eligibility_types'])) {
                  $depBenefits = array_map('trim', explode(',', (string)$dep['benefit_eligibility_types']));
              }
              $depEligible = (int)($dep['eligible_for_benefits'] ?? 0) === 1;
              ?>
              <div class="m1-benefits <?php echo $depEligible ? '' : 'is-off'; ?>">
                <span class="form-label">Benefit Eligibility Type</span>
                <?php foreach (Module1::benefitTypes() as $bt): ?>
                  <label class="m1-check"><input type="checkbox" name="dependents[<?php echo $i; ?>][benefits][]" value="<?php echo Helper::e($bt); ?>" <?php echo in_array($bt, $depBenefits, true) ? 'checked' : ''; ?>> <?php echo Helper::e($bt); ?></label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php $i++; endforeach; ?>
        </div>
        <div class="m1-empty-note form-hint" style="display:<?php echo count($deps) ? 'none' : 'block'; ?>;">No dependents added yet.</div>
        <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-dependents" data-m1-tpl="tpl-dependents">+ Add Dependent</button>
      </div>

      <template id="tpl-dependents">
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Dependent</span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Full Name <span class="required">*</span></label>
              <input type="text" name="dependents[__IDX__][full_name]" class="form-control" maxlength="100" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Date of Birth <span class="required">*</span></label>
              <input type="date" name="dependents[__IDX__][date_of_birth]" class="form-control" value="">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Relationship to Employee</label>
              <select name="dependents[__IDX__][relationship]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::dependentRelationships(), null, 'Select...'); ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Eligible for Employee Benefits <span class="required">*</span></label>
              <select name="dependents[__IDX__][eligible_for_benefits]" class="form-select" data-m1-eligible>
                <option value="no" selected>No</option>
                <option value="yes">Yes</option>
              </select>
            </div>
          </div>
          <div class="m1-benefits is-off">
            <span class="form-label">Benefit Eligibility Type</span>
            <?php foreach (Module1::benefitTypes() as $bt): ?>
              <label class="m1-check"><input type="checkbox" name="dependents[__IDX__][benefits][]" value="<?php echo Helper::e($bt); ?>"> <?php echo Helper::e($bt); ?></label>
            <?php endforeach; ?>
          </div>
        </div>
      </template>

    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary" data-loading>Save Family Info</button>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- ═══════════ MODULE 1 · EMERGENCY CONTACT (1.4) ═══════════ -->
<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Emergency Contact <span style="font-weight:400;font-size:0.8rem;color:var(--text-muted);">Module 1 · 1.4</span></h3></div>
  <form method="POST">
    <input type="hidden" name="section" value="emergency">
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Emergency Contact Name <span class="required">*</span></label>
          <input type="text" name="emergency_contact_name" class="form-control" maxlength="100" value="<?php echo Helper::e($emp['emergency_contact_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Relationship to Employee <span class="required">*</span></label>
          <select name="emergency_contact_relationship" class="form-select" required>
            <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), (string)($emp['emergency_contact_relationship'] ?? ''), 'Select...'); ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Primary Phone Number <span class="required">*</span></label>
          <input type="tel" name="emergency_contact_phone" class="form-control" maxlength="20" value="<?php echo Helper::e($emp['emergency_contact_phone'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Alternate Phone Number</label>
          <input type="tel" name="emergency_contact_alternate_phone" class="form-control" maxlength="20" value="<?php echo Helper::e($emp['emergency_contact_alternate_phone'] ?? ''); ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Contact Address</label>
        <textarea name="emergency_contact_address" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($emp['emergency_contact_address'] ?? ''); ?></textarea>
      </div>

      <label class="form-label" style="margin-top:var(--gap-card);display:block;">Additional Emergency Contacts</label>
      <div class="m1-repeat-wrap">
        <div id="m1-emergency-extra" data-m1-rows data-m1-label="Emergency Contact">
          <?php $i = 0; foreach ($emgs as $emg): ?>
            <div class="m1-repeat-row">
              <div class="m1-repeat-head">
                <span class="m1-row-title">Emergency Contact #<?php echo $i + 1; ?></span>
                <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Contact Name <span class="required">*</span></label>
                  <input type="text" name="emergency_contacts[<?php echo $i; ?>][contact_name]" class="form-control" maxlength="100" value="<?php echo Helper::e($emg['contact_name']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Relationship <span class="required">*</span></label>
                  <select name="emergency_contacts[<?php echo $i; ?>][relationship]" class="form-select">
                    <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), (string)($emg['relationship'] ?? ''), 'Select...'); ?>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Primary Phone Number <span class="required">*</span></label>
                  <input type="tel" name="emergency_contacts[<?php echo $i; ?>][phone_number]" class="form-control" maxlength="20" value="<?php echo Helper::e($emg['phone_number']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Alternate Phone Number</label>
                  <input type="tel" name="emergency_contacts[<?php echo $i; ?>][alternate_phone]" class="form-control" maxlength="20" value="<?php echo Helper::e($emg['alternate_phone'] ?? ''); ?>">
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Contact Address</label>
                <textarea name="emergency_contacts[<?php echo $i; ?>][contact_address]" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($emg['contact_address'] ?? ''); ?></textarea>
              </div>
            </div>
          <?php $i++; endforeach; ?>
        </div>
        <div class="m1-empty-note form-hint" style="display:<?php echo count($emgs) ? 'none' : 'block'; ?>;">No additional emergency contacts.</div>
        <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-emergency-extra" data-m1-tpl="tpl-emergency">+ Add Emergency Contact</button>
      </div>

      <template id="tpl-emergency">
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Emergency Contact</span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Contact Name <span class="required">*</span></label>
              <input type="text" name="emergency_contacts[__IDX__][contact_name]" class="form-control" maxlength="100" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Relationship <span class="required">*</span></label>
              <select name="emergency_contacts[__IDX__][relationship]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), null, 'Select...'); ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Primary Phone Number <span class="required">*</span></label>
              <input type="tel" name="emergency_contacts[__IDX__][phone_number]" class="form-control" maxlength="20" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Alternate Phone Number</label>
              <input type="tel" name="emergency_contacts[__IDX__][alternate_phone]" class="form-control" maxlength="20" value="">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Contact Address</label>
            <textarea name="emergency_contacts[__IDX__][contact_address]" class="form-control" rows="2" maxlength="1000"></textarea>
          </div>
        </div>
      </template>

    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary" data-loading>Save Emergency Contacts</button>
    </div>
  </form>
</div>

<!-- ═══════════ MODULE 1 · EDUCATION & QUALIFICATIONS (1.5) ═══════════ -->
<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Education &amp; Qualifications <span style="font-weight:400;font-size:0.8rem;color:var(--text-muted);">Module 1 · 1.5</span></h3></div>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="section" value="education">
    <div class="card-body">

      <div class="form-group">
        <label class="form-label">Highest Qualification Level <span class="required">*</span></label>
        <select name="highest_qualification_level" class="form-select" required>
          <?php echo Module1::optionsHtml(Module1::qualificationLevels(), (string)($emp['highest_qualification_level'] ?? ''), 'Select...'); ?>
        </select>
      </div>

      <label class="form-label" style="margin-top:var(--gap-card);display:block;">Qualifications</label>
      <div class="m1-repeat-wrap">
        <div id="m1-education" data-m1-rows data-m1-label="Qualification">
          <?php $i = 0; foreach ($edus as $edu): ?>
            <?php $equivHidden = Module1::isEthiopia((string)($edu['country_of_study'] ?? '')); ?>
            <div class="m1-repeat-row">
              <div class="m1-repeat-head">
                <span class="m1-row-title">Qualification #<?php echo $i + 1; ?></span>
                <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Qualification Level <span class="required">*</span></label>
                  <select name="education[<?php echo $i; ?>][qualification_level]" class="form-select">
                    <?php echo Module1::optionsHtml(Module1::qualificationLevels(), (string)($edu['qualification_level'] ?? ''), 'Select...'); ?>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Institution Name <span class="required">*</span></label>
                  <input type="text" name="education[<?php echo $i; ?>][institution_name]" class="form-control" maxlength="150" value="<?php echo Helper::e($edu['institution_name']); ?>">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Field of Study <span class="required">*</span></label>
                  <input type="text" name="education[<?php echo $i; ?>][field_of_study]" class="form-control" maxlength="150" value="<?php echo Helper::e($edu['field_of_study']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Year of Graduation <span class="required">*</span></label>
                  <input type="number" name="education[<?php echo $i; ?>][year_of_graduation]" class="form-control" min="1900" max="<?php echo $yearNow; ?>" value="<?php echo Helper::e((string)$edu['year_of_graduation']); ?>">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Country of Study <span class="required">*</span></label>
                  <select name="education[<?php echo $i; ?>][country_of_study]" class="form-select" data-m1-country>
                    <?php echo Module1::optionsHtml(Module1::countries(), (string)($edu['country_of_study'] ?? ''), 'Select...'); ?>
                  </select>
                </div>
              </div>
              <div class="m1-equiv-block" style="display:<?php echo $equivHidden ? 'none' : ''; ?>;">
                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">Equivalency / COC Status</label>
                    <select name="education[<?php echo $i; ?>][equivalency_status]" class="form-select" data-m1-equiv-status>
                      <?php echo Module1::optionsHtml(Module1::equivalencyStatuses(), (string)($edu['equivalency_status'] ?? ''), 'Select...'); ?>
                    </select>
                    <div class="form-hint">Required for foreign qualifications.</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Equivalency / COC Reference Number</label>
                    <input type="text" name="education[<?php echo $i; ?>][equivalency_reference_number]" class="form-control" maxlength="50" value="<?php echo Helper::e($edu['equivalency_reference_number'] ?? ''); ?>">
                    <div class="form-hint">Required when COC is applied for or granted.</div>
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">Equivalency / COC Document</label>
                  <input type="hidden" name="education[<?php echo $i; ?>][equivalency_document_path]" value="<?php echo Helper::e($edu['equivalency_document_path'] ?? ''); ?>">
                  <div class="form-file">
                    <input type="file" name="equivalency_doc[]" class="form-file-input" accept=".pdf,image/jpeg,image/png">
                    <div class="form-file-label"><?php echo !empty($edu['equivalency_document_path']) ? '✓ Document uploaded — choose a file to replace' : '📁 Upload COC/equivalency document (PDF/JPG/PNG)'; ?></div>
                  </div>
                </div>
              </div>
            </div>
          <?php $i++; endforeach; ?>
        </div>
        <div class="m1-empty-note form-hint" style="display:<?php echo count($edus) ? 'none' : 'block'; ?>;">No qualifications added yet.</div>
        <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-education" data-m1-tpl="tpl-education">+ Add Qualification</button>
      </div>

      <template id="tpl-education">
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Qualification</span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Qualification Level <span class="required">*</span></label>
              <select name="education[__IDX__][qualification_level]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::qualificationLevels(), null, 'Select...'); ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Institution Name <span class="required">*</span></label>
              <input type="text" name="education[__IDX__][institution_name]" class="form-control" maxlength="150" value="">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Field of Study <span class="required">*</span></label>
              <input type="text" name="education[__IDX__][field_of_study]" class="form-control" maxlength="150" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Year of Graduation <span class="required">*</span></label>
              <input type="number" name="education[__IDX__][year_of_graduation]" class="form-control" min="1900" max="<?php echo $yearNow; ?>" value="">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Country of Study <span class="required">*</span></label>
              <select name="education[__IDX__][country_of_study]" class="form-select" data-m1-country>
                <?php echo Module1::optionsHtml(Module1::countries(), null, 'Select...'); ?>
              </select>
            </div>
          </div>
          <div class="m1-equiv-block" style="display:none;">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Equivalency / COC Status</label>
                <select name="education[__IDX__][equivalency_status]" class="form-select" data-m1-equiv-status>
                  <?php echo Module1::optionsHtml(Module1::equivalencyStatuses(), null, 'Select...'); ?>
                </select>
                <div class="form-hint">Required for foreign qualifications.</div>
              </div>
              <div class="form-group">
                <label class="form-label">Equivalency / COC Reference Number</label>
                <input type="text" name="education[__IDX__][equivalency_reference_number]" class="form-control" maxlength="50" value="">
                <div class="form-hint">Required when COC is applied for or granted.</div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Equivalency / COC Document</label>
              <input type="hidden" name="education[__IDX__][equivalency_document_path]" value="">
              <div class="form-file">
                <input type="file" name="equivalency_doc[]" class="form-file-input" accept=".pdf,image/jpeg,image/png">
                <div class="form-file-label">📁 Upload COC/equivalency document (PDF/JPG/PNG)</div>
              </div>
            </div>
          </div>
        </div>
      </template>

      <label class="form-label" style="margin-top:var(--gap-card);display:block;">Languages</label>
      <div class="m1-repeat-wrap">
        <div id="m1-languages" data-m1-rows data-m1-label="Language">
          <?php $i = 0; foreach ($langs as $lang): ?>
            <div class="m1-repeat-row">
              <div class="m1-repeat-head">
                <span class="m1-row-title">Language #<?php echo $i + 1; ?></span>
                <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Language <span class="required">*</span></label>
                  <input type="text" name="languages[<?php echo $i; ?>][language]" class="form-control" maxlength="50" list="m1-language-list" value="<?php echo Helper::e($lang['language']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Proficiency Level <span class="required">*</span></label>
                  <select name="languages[<?php echo $i; ?>][proficiency_level]" class="form-select">
                    <?php echo Module1::optionsHtml(Module1::proficiencyLevels(), (string)($lang['proficiency_level'] ?? ''), 'Select...'); ?>
                  </select>
                </div>
              </div>
            </div>
          <?php $i++; endforeach; ?>
        </div>
        <div class="m1-empty-note form-hint" style="display:<?php echo count($langs) ? 'none' : 'block'; ?>;">No languages added yet.</div>
        <datalist id="m1-language-list">
          <option value="Amharic"><option value="Afaan Oromo"><option value="Tigrinya"><option value="Somali"><option value="Arabic"><option value="English"><option value="French"><option value="Spanish"><option value="German">
        </datalist>
        <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-languages" data-m1-tpl="tpl-languages">+ Add Language</button>
      </div>

      <template id="tpl-languages">
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Language</span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Language <span class="required">*</span></label>
              <input type="text" name="languages[__IDX__][language]" class="form-control" maxlength="50" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Proficiency Level <span class="required">*</span></label>
              <select name="languages[__IDX__][proficiency_level]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::proficiencyLevels(), null, 'Select...'); ?>
              </select>
            </div>
          </div>
        </div>
      </template>

      <label class="form-label" style="margin-top:var(--gap-card);display:block;">Training &amp; Certifications</label>
      <p class="form-hint">e.g. BLS, ACLS, IPC. Professional licenses belong in the Clinical section.</p>
      <div class="m1-repeat-wrap">
        <div id="m1-trainings" data-m1-rows data-m1-label="Training / Certification">
          <?php $i = 0; foreach ($trns as $trn): ?>
            <div class="m1-repeat-row">
              <div class="m1-repeat-head">
                <span class="m1-row-title">Training / Certification #<?php echo $i + 1; ?></span>
                <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Program Name <span class="required">*</span></label>
                  <input type="text" name="trainings[<?php echo $i; ?>][program_name]" class="form-control" maxlength="100" placeholder="e.g. BLS, ACLS, IPC" value="<?php echo Helper::e($trn['program_name']); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Category</label>
                  <select name="trainings[<?php echo $i; ?>][program_category]" class="form-select">
                    <option value="">Select...</option>
                    <?php echo Module1::optionsHtml(Module1::trainingCategories(), (string)($trn['program_category'] ?? ''), ''); ?>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Provider</label>
                  <input type="text" name="trainings[<?php echo $i; ?>][provider]" class="form-control" maxlength="100" value="<?php echo Helper::e($trn['provider'] ?? ''); ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Date Completed</label>
                  <input type="date" name="trainings[<?php echo $i; ?>][date]" class="form-control" value="<?php echo Helper::e($trn['date'] ?? ''); ?>">
                </div>
              </div>
            </div>
          <?php $i++; endforeach; ?>
        </div>
        <div class="m1-empty-note form-hint" style="display:<?php echo count($trns) ? 'none' : 'block'; ?>;">No training/certifications added yet.</div>
        <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-trainings" data-m1-tpl="tpl-training">+ Add Training / Certification</button>
      </div>

      <template id="tpl-training">
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Training / Certification</span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Program Name <span class="required">*</span></label>
              <input type="text" name="trainings[__IDX__][program_name]" class="form-control" maxlength="100" placeholder="e.g. BLS, ACLS, IPC" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select name="trainings[__IDX__][program_category]" class="form-select">
                <option value="">Select...</option>
                <?php echo Module1::optionsHtml(Module1::trainingCategories(), null, ''); ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Provider</label>
              <input type="text" name="trainings[__IDX__][provider]" class="form-control" maxlength="100" value="">
            </div>
            <div class="form-group">
              <label class="form-label">Date Completed</label>
              <input type="date" name="trainings[__IDX__][date]" class="form-control" value="">
            </div>
          </div>
        </div>
      </template>

    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary" data-loading>Save Education &amp; Qualifications</button>
    </div>
  </form>
</div>

<!-- ═══════════ EMPLOYMENT (existing section) ═══════════ -->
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
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Hire Date</label>
          <input type="date" name="hire_date" class="form-control" value="<?php echo Helper::e($emp['hire_date']); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contract Type</label>
          <select name="contract_type" class="form-select">
            <?php foreach (['permanent' => 'Permanent', 'fixed_term' => 'Fixed Term', 'casual' => 'Casual', 'intern' => 'Intern', 'consultant' => 'Consultant'] as $ct => $ctl): ?>
              <option value="<?php echo $ct; ?>" <?php echo ($emp['contract_type'] ?? '') === $ct ? 'selected' : ''; ?>><?php echo $ctl; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Contract End Date</label>
          <input type="date" name="contract_end_date" class="form-control" value="<?php echo Helper::e($emp['contract_end_date'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Probation End Date</label>
          <input type="date" name="probation_end_date" class="form-control" value="<?php echo Helper::e($emp['probation_end_date'] ?? ''); ?>">
        </div>
      </div>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary" data-loading>Save Employment Info</button>
    </div>
  </form>
</div>

<script src="<?php echo ASSETS_URL; ?>/js/module1.js"></script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
