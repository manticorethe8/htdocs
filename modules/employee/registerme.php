<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/AlertEngine.php';
require_once __DIR__ . '/../../core/Helper.php';
require_once __DIR__ . '/../../core/RBAC.php';


Auth::requireAuth();

$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'employee_create')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$step = min(10, max(1, intval($_GET['step'] ?? 1)));
$wizardKey = 'employee_wizard';
$error = '';
$success = '';

// Initialise wizard session storage
if (!isset($_SESSION[$wizardKey])) {
    $_SESSION[$wizardKey] = [];
}

// ── STEP SUBMISSION HANDLER ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Steps 1-9: accumulate data in session and advance
    if ($step < 10) {
        foreach ($_POST as $key => $val) {
            if ($key === 'step') continue;
            $_SESSION[$wizardKey][$key] = $val;
        }
        // Handle file upload for photo on step 1
        if ($step === 1 && !empty($_FILES['photo']['tmp_name'])) {
            $photo = $_FILES['photo'];
            $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png'];
            if (in_array($ext, $allowed) && $photo['size'] <= MAX_UPLOAD_SIZE_BYTES) {
                $fname = 'emp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = UPLOADS_PATH . '/employees/' . $fname;
                if (move_uploaded_file($photo['tmp_name'], $dest)) {
                    $_SESSION[$wizardKey]['photo_path'] = 'uploads/employees/' . $fname;
                }
            }
        }
        header('Location: ' . BASE_URL . '/modules/employee/create.php?step=' . ($step + 1));
        exit;
    }

    // Step 10: final save — merge last-step POST data first
    foreach ($_POST as $key => $val) {
        if ($key === 'step') continue;
        $_SESSION[$wizardKey][$key] = $val;
    }

    $data = $_SESSION[$wizardKey];

    // ── VALIDATION ───────────────────────────────────────────────────
    $required = ['first_name', 'last_name', 'email', 'department_id', 'job_title_id', 'hire_date'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $error = 'Please complete all required fields (Steps 1-2). Click Back to review.';
            break;
        }
    }

    if (!$error) {
        try {
            Database::beginTransaction();

            // 1. Generate employee_id
            $baseId = Helper::generateEmployeeId($data['first_name'], $data['last_name']);
            $employeeId = $baseId;
            $suffix = 1;
            while (Database::fetchOne("SELECT 1 FROM employees WHERE employee_id = ?", [$employeeId])) {
                $employeeId = $baseId . '_' . $suffix;
                $suffix++;
            }

            // 2. Insert employees
            Database::query(
                "INSERT INTO employees
                 (employee_id, first_name, last_name, middle_name, email, phone,
                  date_of_birth, gender, nationality, marital_status, address,
                  emergency_contact_name, emergency_contact_phone, photo_path,
                  department_id, job_title_id, job_grade_id, work_location_id,
                  hire_date, contract_type, contract_end_date, probation_end_date,
                  line_manager_id, employment_status, profile_completion_pct)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    $data['first_name'],
                    $data['last_name'],
                    $data['middle_name'] ?? null,
                    $data['email'],
                    $data['phone'] ?? null,
                    $data['date_of_birth'] ?: null,
                    $data['gender'] ?: null,
                    $data['nationality'] ?? null,
                    $data['marital_status'] ?: null,
                    $data['address'] ?? null,
                    $data['emergency_contact_name'] ?? null,
                    $data['emergency_contact_phone'] ?? null,
                    $data['photo_path'] ?? null,
                    $data['department_id'] ?: null,
                    $data['job_title_id'] ?: null,
                    $data['job_grade_id'] ?: null,
                    $data['work_location_id'] ?: null,
                    $data['hire_date'],
                    $data['contract_type'] ?? 'permanent',
                    $data['contract_end_date'] ?: null,
                    $data['probation_end_date'] ?: null,
                    $data['line_manager_id'] ?: null,
                    'active',
                    100.00
                ]
            );

            // 3. Insert employee_payroll
            Database::query(
                "INSERT INTO employee_payroll
                 (employee_id, basic_salary, currency, bank_name, bank_account_number,
                  pension_number, tax_identification_number, is_overtime_eligible)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    $data['basic_salary'] ?: 0.00,
                    $data['currency'] ?? 'ETB',
                    $data['bank_name'] ?? null,
                    $data['bank_account_number'] ?? null,
                    $data['pension_number'] ?? null,
                    $data['tax_identification_number'] ?? null,
                    !empty($data['is_overtime_eligible']) ? 1 : 0
                ]
            );

            // 4. Insert clinical_credentials (if licenses provided)
            if (!empty($data['licenses']) && is_array($data['licenses'])) {
                foreach ($data['licenses'] as $lic) {
                    if (empty($lic['license_type']) || empty($lic['license_number'])) continue;
                    Database::query(
                        "INSERT INTO clinical_credentials
                         (employee_id, license_type, license_number, issuing_body, issue_date, expiry_date)
                         VALUES (?, ?, ?, ?, ?, ?)",
                        [
                            $employeeId,
                            $lic['license_type'],
                            $lic['license_number'],
                            $lic['issuing_body'] ?? '',
                            $lic['issue_date'] ?: null,
                            $lic['expiry_date'] ?: null
                        ]
                    );
                }
            }

            // 5. Insert leave_balances from policy group entitlements
            if (!empty($data['leave_policy_group_id'])) {
                $entitlements = Database::fetchAll(
                    "SELECT leave_type_id, entitlement_days, max_carry_over
                     FROM leave_policy_entitlements
                     WHERE policy_group_id = ?",
                    [$data['leave_policy_group_id']]
                );
                $year = (int)date('Y');
                foreach ($entitlements as $ent) {
                    Database::query(
                        "INSERT INTO leave_balances
                         (employee_id, leave_type_id, policy_group_id, entitlement_days,
                          used_days, pending_days, carried_over_days, encashed_days, year)
                         VALUES (?, ?, ?, ?, 0.00, 0.00, ?, 0.00, ?)",
                        [
                            $employeeId,
                            $ent['leave_type_id'],
                            $data['leave_policy_group_id'],
                            $ent['entitlement_days'],
                            $ent['max_carry_over'],
                            $year
                        ]
                    );
                }
            }

            // 6. Insert compliance_health
            Database::query(
                "INSERT INTO compliance_health
                 (employee_id, vaccination_name, vaccination_date, tb_screening_date,
                  medical_fitness_expiry_date, background_check_status)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    $data['vaccination_name'] ?? null,
                    $data['vaccination_date'] ?: null,
                    $data['tb_screening_date'] ?: null,
                    $data['medical_fitness_expiry_date'] ?: null,
                    $data['background_check_status'] ?? 'pending'
                ]
            );

            // 7. Insert employee_documents (if file uploaded on step 9)
            if (!empty($_FILES['document_file']['tmp_name'])) {
                $doc = $_FILES['document_file'];
                $ext = strtolower(pathinfo($doc['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
                if (in_array($ext, $allowed) && $doc['size'] <= MAX_UPLOAD_SIZE_BYTES) {
                    $fname = 'doc_' . $employeeId . '_' . time() . '.' . $ext;
                    $dest = UPLOADS_PATH . '/documents/' . $fname;
                    if (move_uploaded_file($doc['tmp_name'], $dest)) {
                        Database::query(
                            "INSERT INTO employee_documents
                             (employee_id, document_type, document_category, file_name,
                              file_path, file_size, mime_type, uploaded_by, description)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [
                                $employeeId,
                                $data['document_type'] ?? 'other',
                                $data['document_category'] ?? null,
                                $doc['name'],
                                'uploads/documents/' . $fname,
                                $doc['size'],
                                $doc['type'],
                                Auth::id(),
                                $data['document_description'] ?? null
                            ]
                        );
                    }
                }
            }

            // 8. Create system_user + role assignment (if requested on step 7)
            $systemUserId = null;
            if (!empty($data['system_username']) || !empty($data['system_role_id'])) {
                $username = !empty($data['system_username'])
                    ? $data['system_username']
                    : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['first_name'] . $data['last_name']));

                // Ensure unique username
                $baseUser = $username;
                $uSuffix = 1;
                while (Database::fetchOne("SELECT 1 FROM system_users WHERE username = ?", [$username])) {
                    $username = $baseUser . $uSuffix;
                    $uSuffix++;
                }

                $tempPassword = Helper::tempPassword();
                $passwordHash = password_hash($tempPassword, PASSWORD_BCRYPT);

                Database::query(
                    "INSERT INTO system_users
                     (username, email, password_hash, first_name, last_name, phone,
                      employee_id, is_active, force_change_password, mfa_enabled)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, 0)",
                    [
                        $username,
                        $data['email'],
                        $passwordHash,
                        $data['first_name'],
                        $data['last_name'],
                        $data['phone'] ?? null,
                        $employeeId
                    ]
                );
                $systemUserId = (int)Database::lastInsertId();

                // Assign role
                if (!empty($data['system_role_id'])) {
                    Database::query(
                        "INSERT INTO user_role_assignments
                         (user_id, role_id, assigned_by, assigned_at, is_active)
                         VALUES (?, ?, ?, NOW(), 1)",
                        [$systemUserId, $data['system_role_id'], Auth::id()]
                    );
                }

                // Send welcome email
                if (!empty($data['send_welcome_email'])) {
                    Mailer::sendWelcome(
                        $data['email'],
                        $data['first_name'] . ' ' . $data['last_name'],
                        $username,
                        $tempPassword
                    );
                }

                // Link employee to system user
                Database::query(
                    "UPDATE employees SET system_user_id = ? WHERE employee_id = ?",
                    [$systemUserId, $employeeId]
                );
            }

            // 9. Audit trail
            AuditTrail::log('employees', $employeeId, 'create', null, [
                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'email'      => $data['email'],
                'department' => $data['department_id'],
            ]);

            Database::commit();

            // Clear wizard session
            unset($_SESSION[$wizardKey]);

            Toast::success('Employee created successfully: ' . $employeeId);
            header('Location: ' . BASE_URL . '/modules/employee/view.php?id=' . urlencode($employeeId));
            exit;

        } catch (PDOException $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            error_log("[EMPLOYEE CREATE ERROR] " . $e->getMessage());
            $error = 'Failed to save employee. Please check all required fields and try again.';
        } catch (Exception $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            error_log("[EMPLOYEE CREATE ERROR] " . $e->getMessage());
            $error = 'An unexpected error occurred. Please try again.';
        }
    }
}

// ── PRE-POPULATE FROM SESSION ────────────────────────────────────────
$wiz = $_SESSION[$wizardKey] ?? [];

// Load reference data
$departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
$jobTitles   = Database::fetchAll("SELECT id, title_name FROM job_titles WHERE is_active = 1 ORDER BY title_name");
$jobGrades   = Database::fetchAll("SELECT id, grade_name FROM job_grades WHERE is_active = 1 ORDER BY grade_level");
$workLocations = Database::fetchAll("SELECT id, location_name FROM work_locations WHERE is_active = 1 ORDER BY location_name");
$shiftGroups = Database::fetchAll("SELECT id, shift_name FROM shift_groups WHERE is_active = 1 ORDER BY shift_name");
$leavePolicyGroups = Database::fetchAll("SELECT id, group_name FROM leave_policy_groups WHERE is_active = 1 ORDER BY group_name");
$roles = Database::fetchAll("SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");

$tabs = [
    1 => ['label' => 'Personal',      'file' => 'personal.php'],
    2 => ['label' => 'Employment',    'file' => 'employment.php'],
    3 => ['label' => 'Clinical',      'file' => 'clinical.php'],
    4 => ['label' => 'Payroll',       'file' => 'payroll_info.php'],
    5 => ['label' => 'Attendance',    'file' => 'attendance_info.php'],
    6 => ['label' => 'Leave',         'file' => 'leave_info.php'],
    7 => ['label' => 'Access',        'file' => 'access.php'],
    8 => ['label' => 'Compliance',    'file' => 'compliance.php'],
    9 => ['label' => 'Documents',     'file' => 'documents.php'],
    10 => ['label' => 'EMR',          'file' => 'emr_integration.php'],
];

$pageTitle = 'Create Employee';
//$pageDescription = 'Step ' . $step . ' of 10 — New employee onboarding wizard.';

ob_start();
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">

<style>
:root{
  --ink:#16233a;
  --navy:#1b3a5c;
  --navy-deep:#122740;
  --teal:#2a9d8f;
  --teal-soft:#e4f4f2;
  --paper:#f6f7fa;
  --line:#e2e6ed;
  --muted:#66748c;
  --amber:#e8a33d;
  --danger:#d1495b;
  --radius:14px;
}

body{
  background:var(--paper);
  font-family:'Inter',sans-serif;
  color:var(--ink);
  
}
h1,h2,h3,h4,.brand,.step-title,.review-section h6{
  font-family:'Sora',sans-serif;
}
.mono{font-family:'IBM Plex Mono',monospace;}

.shell{
  
  margin-top:0;
  padding:36px 24px 80px;
  display:grid;
  grid-template-columns:270px 1fr;
  gap:32px;
  align-items:start;
}
@media (max-width:900px){
  .shell{grid-template-columns:1fr;}
}

.rail{
  background:#fff;
  border:1px solid var(--line);
  border-radius:var(--radius);
  padding:22px 20px;

}
.rail h6{
  text-transform:uppercase;
  font-size:.7rem;
  letter-spacing:.12em;
  color:var(--muted);
  font-weight:700;
  margin-bottom:18px;
}
.rail-step{
  display:flex;
  gap:12px;
  position:relative;
  padding-bottom:26px;
}
.rail-step:last-child{padding-bottom:0;}
.rail-step .connector{
  position:absolute;
  left:15px; top:32px; bottom:0;
  width:2px;
  background:var(--line);
}
.rail-step:last-child .connector{display:none;}
.rail-step.done .connector{background:var(--teal);}
.rail-num{
  width:32px;height:32px;border-radius:50%;
  flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
  font-size:.82rem;font-weight:700;
  border:2px solid var(--line);
  color:var(--muted);
  background:#fff;
  transition:all .2s ease;
  z-index:1;
}
.rail-step.active .rail-num{
  border-color:var(--navy);
  background:var(--navy);
  color:#fff;
}
.rail-step.done .rail-num{
  border-color:var(--teal);
  background:var(--teal);
  color:#fff;
}
.rail-label{padding-top:4px;}
.rail-label .t{font-size:.86rem;font-weight:600;color:var(--ink);}
.rail-step.active .rail-label .t{color:var(--navy);}
.rail-label .d{font-size:.74rem;color:var(--muted);margin-top:1px;}

.rail-progress{
  margin-top:20px;
  padding-top:16px;
  border-top:1px dashed var(--line);
  font-size:.76rem;
  color:var(--muted);
}
.rail-progress .bar{
  height:6px;border-radius:4px;background:var(--line);
  margin-top:8px;overflow:hidden;
}
.rail-progress .bar span{
  display:block;height:100%;
  background:linear-gradient(90deg,var(--teal),var(--navy));
  transition:width .3s ease;
}

/* mobile horizontal stepper */
.rail-mobile{display:none;}
@media (max-width:900px){
  .rail{display:none;}
  .rail-mobile{
    display:flex;
    gap:6px;
    background:#fff;
    border:1px solid var(--line);
    border-radius:var(--radius);
    padding:14px;
    overflow-x:auto;
  }
  .rail-mobile .dot{
    flex:1;min-width:34px;height:6px;border-radius:4px;background:var(--line);
  }
  .rail-mobile .dot.done{background:var(--teal);}
  .rail-mobile .dot.active{background:var(--navy);}
}

/* ---------- Card ---------- */
.card-form{
  background:#fff;
  border:1px solid var(--line);
  border-radius:var(--radius);
  padding:34px 36px;
}
@media (max-width:600px){.card-form{padding:24px 18px;}}

.step-eyebrow{
  font-size:.72rem;
  font-weight:700;
  letter-spacing:.12em;
  text-transform:uppercase;
  color:var(--teal);
  margin-bottom:6px;
}
.step-title{
  font-size:1.5rem;
  font-weight:700;
  color:var(--navy-deep);
  margin-bottom:4px;
}
.step-desc{
  color:var(--muted);
  font-size:.88rem;
  margin-bottom:26px;
}

label.form-label{
  font-size:.82rem;
  font-weight:600;
  color:var(--ink);
  margin-bottom:5px;
}
.form-label .req{color:var(--danger);}
.form-control,.form-select{
  border:1px solid var(--line);
  border-radius:9px;
  padding:.55rem .75rem;
  font-size:.92rem;
}
.form-control:focus,.form-select:focus{
  border-color:var(--teal);
  box-shadow:0 0 0 3px var(--teal-soft);
}
.form-text{font-size:.76rem;}

.section-tag{
  display:inline-flex;align-items:center;gap:6px;
  font-size:.74rem;font-weight:700;color:var(--navy);
  background:var(--teal-soft);
  padding:4px 10px;border-radius:20px;
  margin:26px 0 14px;
}
.section-tag:first-of-type{margin-top:0;}
.section-tag i{font-size:.7rem;}

.upload-box{
  border:1.5px dashed var(--line);
  border-radius:10px;
  padding:18px;
  text-align:center;
  color:var(--muted);
  font-size:.84rem;
  background:var(--paper);
  cursor:pointer;
  transition:.15s;
}
.upload-box:hover{border-color:var(--teal);color:var(--teal);}
.upload-box i{font-size:1.3rem;display:block;margin-bottom:6px;}

/* footer nav */
.form-footer{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-top:30px;
  padding-top:22px;
  border-top:1px solid var(--line);
}
.btn-nav{
  font-weight:600;
  font-size:.88rem;
  padding:.55rem 1.4rem;
  border-radius:9px;
}
.btn-primary-nav{
  background:var(--navy);
  border-color:var(--navy);
}
.btn-primary-nav:hover{background:var(--navy-deep);border-color:var(--navy-deep);}
.btn-outline-nav{
  border-color:var(--line);
  color:var(--ink);
  background:#fff;
}
.btn-outline-nav:hover{background:var(--paper);}
.btn-submit{
  background:var(--teal);
  border-color:var(--teal);
}
.btn-submit:hover{background:#228176;border-color:#228176;}

.step-pane{display:none;}
.step-pane.active{display:block;animation:fade .25s ease;}
@keyframes fade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}}

/* review */
.review-section{
  border:1px solid var(--line);
  border-radius:10px;
  padding:16px 18px;
  margin-bottom:14px;
}
.review-section h6{
  font-size:.82rem;font-weight:700;color:var(--navy);
  text-transform:uppercase;letter-spacing:.06em;
  margin-bottom:10px;
  display:flex;align-items:center;justify-content:between;
}
.review-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:8px 20px;
}
@media (max-width:560px){.review-grid{grid-template-columns:1fr;}}
.review-item .k{font-size:.72rem;color:var(--muted);}
.review-item .v{font-size:.86rem;font-weight:600;color:var(--ink);}
.edit-link{font-size:.74rem;color:var(--teal);text-decoration:none;font-weight:600;cursor:pointer;}
.edit-link:hover{text-decoration:underline;}

.form-check-input:checked{background-color:var(--teal);border-color:var(--teal);}

/* success screen */
.success-wrap{
  text-align:center;
  padding:60px 20px;
}
.success-icon{
  width:76px;height:76px;border-radius:50%;
  background:var(--teal-soft);
  color:var(--teal);
  display:flex;align-items:center;justify-content:center;
  font-size:2rem;
  margin:0 auto 20px;
}
.emp-id-badge{
  display:inline-block;
  margin-top:10px;
  padding:8px 18px;
  border-radius:8px;
  background:var(--navy-deep);
  color:#fff;
  font-family:'IBM Plex Mono',monospace;
  font-size:1rem;
  letter-spacing:1px;
}
</style>
</head>
<body>



<div class="container-fluid pt-0 mt-0 px-0 shell">
  <div class="rail" id="rail">
    <h6>Registration Steps</h6>
    <div id="railSteps"></div>
    <div class="rail-progress">
      <div class="d-flex justify-content-between"><span id="progressText">Step 1 of 7</span><span id="progressPct">0%</span></div>
      <div class="bar"><span id="progressBar" style="width:0%"></span></div>
    </div>
  </div>

  <div>
    <div class="rail-mobile" id="railMobile"></div>
    <div style="height:14px" class="d-none d-md-none"></div>

    <form class="card-form mt-3 mt-md-0" id="regForm" novalidate>

      <div class="step-pane active" data-step="0">
        <div class="step-eyebrow">Step 1 of 7</div>
        <h2 class="step-title">Personal Information</h2>
        <p class="step-desc">Basic identity details as they appear on official documents.</p>

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" data-label="First name">First Name <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="First name">
            <div class="invalid-feedback">First name is required.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Middle name">Middle Name</label>
            <input type="text" class="form-control" data-label="Middle name">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Last name">Last Name <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Last name">
            <div class="invalid-feedback">Last name is required.</div>
          </div>

          <div class="col-md-4">
            <label class="form-label" data-label="Date of birth">Date of Birth <span class="req">*</span></label>
            <input type="date" class="form-control" required data-label="Date of birth">
            <div class="invalid-feedback">Please provide a date of birth.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Gender">Gender <span class="req">*</span></label>
            <select class="form-select" required data-label="Gender">
              <option value="" selected disabled>Select…</option>
              <option>Female</option><option>Male</option>
            </select>
            <div class="invalid-feedback">Please select a gender.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Marital status">Marital Status</label>
            <select class="form-select" data-label="Marital status">
              <option value="" selected disabled>Select…</option>
              <option>Single</option><option>Married</option><option>Divorced</option><option>Widowed</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label" data-label="Nationality">Nationality <span class="req">*</span></label>
            <select class="form-select" id="nationalitySelect" required data-label="Nationality">
              <option value="" selected disabled>Loading nationalities…</option>
            </select>
            <div class="invalid-feedback">Nationality is required.</div>
            <div class="form-text" id="nationalityStatus"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="National ID / Passport No.">National ID / Passport No. <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="National ID / Passport No.">
            <div class="invalid-feedback">This field is required.</div>
          </div>

          <div class="col-12">
            <label class="form-label">Photo (optional)</label>
            <div class="upload-box"><i class="fa-regular fa-image"></i>Click or drag to upload a passport-style photo (JPG/PNG, max 2MB)
              <input type="file" accept="image/*" class="d-none">
            </div>
          </div>
        </div>
      </div>

  
      <div class="step-pane" data-step="1">
        <div class="step-eyebrow">Step 2 of 7</div>
        <h2 class="step-title">Contact &amp; Address</h2>
        <p class="step-desc">How we and colleagues can reach you.</p>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" data-label="Personal email">Personal Email <span class="req">*</span></label>
            <input type="email" class="form-control" required data-label="Personal email">
            <div class="invalid-feedback">A valid email is required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Mobile number">Mobile Number <span class="req">*</span></label>
            <input type="tel" class="form-control" required placeholder="+1 555 000 0000" data-label="Mobile number">
            <div class="invalid-feedback">Mobile number is required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Alternate phone">Alternate Phone</label>
            <input type="tel" class="form-control" data-label="Alternate phone">
          </div>

          <div class="col-12"><div class="section-tag"><i class="fa-solid fa-location-dot"></i>Current Address</div></div>
          <div class="col-12">
            <label class="form-label" data-label="Street address (current)">Street Address <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Street address (current)">
            <div class="invalid-feedback">Street address is required.</div>
          </div>
          <div class="col-md-3">
            <label class="form-label" data-label="City (current)">City <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="City (current)">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-3">
            <label class="form-label" data-label="State / Region (current)">State / Region</label>
            <input type="text" class="form-control" data-label="State / Region (current)">
          </div>
          <div class="col-md-3">
            <label class="form-label" data-label="Postal code (current)">Postal Code</label>
            <input type="text" class="form-control" data-label="Postal code (current)">
          </div>
          <div class="col-md-3">
            <label class="form-label" data-label="Country (current)">Country <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Country (current)">
            <div class="invalid-feedback">Required.</div>
          </div>

          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="sameAddress">
              <label class="form-check-label" for="sameAddress" style="font-size:.85rem;">Permanent address is the same as current address</label>
            </div>
          </div>

          <div class="col-12" id="permanentBlock"><div class="section-tag"><i class="fa-solid fa-house"></i>Permanent Address</div></div>
          <div class="col-12 perm-field">
            <label class="form-label" data-label="Street address (permanent)">Street Address</label>
            <input type="text" class="form-control" data-label="Street address (permanent)">
          </div>
          <div class="col-md-4 perm-field">
            <label class="form-label" data-label="City (permanent)">City</label>
            <input type="text" class="form-control" data-label="City (permanent)">
          </div>
          <div class="col-md-4 perm-field">
            <label class="form-label" data-label="State / Region (permanent)">State / Region</label>
            <input type="text" class="form-control" data-label="State / Region (permanent)">
          </div>
          <div class="col-md-4 perm-field">
            <label class="form-label" data-label="Country (permanent)">Country</label>
            <input type="text" class="form-control" data-label="Country (permanent)">
          </div>
        </div>
      </div>

      <!-- STEP 3: Employment Details -->
      <div class="step-pane" data-step="2">
        <div class="step-eyebrow">Step 3 of 7</div>
        <h2 class="step-title">Employment Details</h2>
        <p class="step-desc">Role, department, and reporting structure.</p>

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" data-label="Employee ID">Employee ID</label>
            <input type="text" class="form-control" placeholder="Auto-generated if left blank" data-label="Employee ID">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Department">Department <span class="req">*</span></label>
            <select class="form-select" required data-label="Department">
              <option value="" selected disabled>Select…</option>
              <option>Engineering</option><option>Human Resources</option><option>Finance</option>
              <option>Sales</option><option>Marketing</option><option>Operations</option><option>Customer Support</option>
            </select>
            <div class="invalid-feedback">Department is required.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Job title">Job Title / Position <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Job title">
            <div class="invalid-feedback">Job title is required.</div>
          </div>

          <div class="col-md-4">
            <label class="form-label" data-label="Employment type">Employment Type <span class="req">*</span></label>
            <select class="form-select" required data-label="Employment type">
              <option value="" selected disabled>Select…</option>
              <option>Full-time</option><option>Part-time</option><option>Contract</option><option>Intern</option>
            </select>
            <div class="invalid-feedback">Please select an employment type.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Date of joining">Date of Joining <span class="req">*</span></label>
            <input type="date" class="form-control" required data-label="Date of joining">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Work location">Work Location <span class="req">*</span></label>
            <select class="form-select" required data-label="Work location">
              <option value="" selected disabled>Select…</option>
              <option>Head Office</option><option>Branch Office</option><option>Remote</option><option>Hybrid</option>
            </select>
            <div class="invalid-feedback">Required.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" data-label="Reporting manager">Reporting Manager</label>
            <input type="text" class="form-control" data-label="Reporting manager">
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Employment status">Employment Status</label>
            <select class="form-select" data-label="Employment status">
              <option>Probation</option><option>Confirmed</option><option>Notice Period</option>
            </select>
          </div>
        </div>
      </div>

      <!-- STEP 4: Education & Experience -->
      <div class="step-pane" data-step="3">
        <div class="step-eyebrow">Step 4 of 7</div>
        <h2 class="step-title">Education &amp; Experience</h2>
        <p class="step-desc">Academic background and prior work history.</p>

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" data-label="Highest qualification">Highest Qualification <span class="req">*</span></label>
            <select class="form-select" required data-label="Highest qualification">
              <option value="" selected disabled>Select…</option>
              <option>High School</option><option>Diploma</option><option>Bachelor's Degree</option>
              <option>Master's Degree</option><option>Doctorate</option><option>Other</option>
            </select>
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Institution">Institution</label>
            <input type="text" class="form-control" data-label="Institution">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Field of study">Field of Study</label>
            <input type="text" class="form-control" data-label="Field of study">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Year of graduation">Year of Graduation</label>
            <input type="number" min="1950" max="2030" class="form-control" placeholder="e.g. 2021" data-label="Year of graduation">
          </div>

          <div class="col-12"><div class="section-tag"><i class="fa-solid fa-briefcase"></i>Work Experience</div></div>
          <div class="col-md-4">
            <label class="form-label" data-label="Previous employer">Previous Employer</label>
            <input type="text" class="form-control" data-label="Previous employer">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Previous job title">Previous Job Title</label>
            <input type="text" class="form-control" data-label="Previous job title">
          </div>
          <div class="col-md-4">
            <label class="form-label" data-label="Years of experience">Total Years of Experience</label>
            <input type="number" min="0" step="0.5" class="form-control" data-label="Years of experience">
          </div>
          <div class="col-12">
            <label class="form-label" data-label="Certifications / skills">Certifications / Key Skills</label>
            <textarea class="form-control" rows="2" placeholder="e.g. PMP, AWS Certified, Excel, Salesforce…" data-label="Certifications / skills"></textarea>
          </div>
        </div>
      </div>

      <!-- STEP 5: Emergency Contact -->
      <div class="step-pane" data-step="4">
        <div class="step-eyebrow">Step 5 of 7</div>
        <h2 class="step-title">Emergency Contact</h2>
        <p class="step-desc">Who should we contact in case of an emergency?</p>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" data-label="Emergency contact name">Full Name <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Emergency contact name">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Relationship">Relationship <span class="req">*</span></label>
            <select class="form-select" required data-label="Relationship">
              <option value="" selected disabled>Select…</option>
              <option>Parent</option><option>Spouse</option><option>Sibling</option><option>Child</option><option>Friend</option><option>Other</option>
            </select>
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Emergency phone">Phone Number <span class="req">*</span></label>
            <input type="tel" class="form-control" required data-label="Emergency phone">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Emergency alternate phone">Alternate Phone</label>
            <input type="tel" class="form-control" data-label="Emergency alternate phone">
          </div>
          <div class="col-12">
            <label class="form-label" data-label="Emergency contact address">Address</label>
            <textarea class="form-control" rows="2" data-label="Emergency contact address"></textarea>
          </div>
        </div>
      </div>

      <!-- STEP 6: Bank & Payroll -->
      <div class="step-pane" data-step="5">
        <div class="step-eyebrow">Step 6 of 7</div>
        <h2 class="step-title">Bank &amp; Payroll Details</h2>
        <p class="step-desc">Used to process salary payments. Kept confidential and encrypted.</p>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" data-label="Bank name">Bank Name <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Bank name">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Account holder name">Account Holder Name <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Account holder name">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Account number">Account Number <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="Account number">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="IFSC / SWIFT / Routing code">IFSC / SWIFT / Routing Code <span class="req">*</span></label>
            <input type="text" class="form-control" required data-label="IFSC / SWIFT / Routing code">
            <div class="invalid-feedback">Required.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Tax ID (SSN / TIN)">Tax ID (SSN / TIN)</label>
            <input type="text" class="form-control" data-label="Tax ID (SSN / TIN)">
          </div>
          <div class="col-md-6">
            <label class="form-label" data-label="Preferred payment method">Preferred Payment Method</label>
            <select class="form-select" data-label="Preferred payment method">
              <option>Direct Deposit / Bank Transfer</option><option>Cheque</option><option>Mobile Money</option>
            </select>
          </div>
        </div>
      </div>

      <!-- STEP 7: Documents & Review -->
      <div class="step-pane" data-step="6">
        <div class="step-eyebrow">Step 7 of 7</div>
        <h2 class="step-title">Documents, Review &amp; Submit</h2>
        <p class="step-desc">Attach supporting documents, confirm your details, and submit.</p>

        <div class="row g-3 mb-2">
          <div class="col-md-4">
            <label class="form-label">Government ID Copy</label>
            <div class="upload-box"><i class="fa-regular fa-id-card"></i>Upload ID / Passport<input type="file" class="d-none"></div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Resume / CV</label>
            <div class="upload-box"><i class="fa-regular fa-file-lines"></i>Upload Resume<input type="file" class="d-none"></div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Certificates</label>
            <div class="upload-box"><i class="fa-regular fa-file-zipper"></i>Upload Certificates<input type="file" class="d-none" multiple></div>
          </div>
        </div>

        <div class="section-tag"><i class="fa-solid fa-list-check"></i>Review Your Information</div>
        <div id="reviewOutput"></div>

        <div class="form-check mt-3">
          <input class="form-check-input" type="checkbox" id="agreeCheck" required>
          <label class="form-check-label" for="agreeCheck" style="font-size:.85rem;">
            I confirm the information provided is accurate and I agree to the company's data processing policy. <span class="req">*</span>
          </label>
          <div class="invalid-feedback">You must confirm before submitting.</div>
        </div>
      </div>

      <!-- SUCCESS STATE -->
      <div class="step-pane" data-step="success">
        <div class="success-wrap">
          <div class="success-icon"><i class="fa-solid fa-check"></i></div>
          <h2 class="step-title">Registration Submitted</h2>
          <p class="step-desc">The employee record has been created in the HRIS and routed to HR for verification.</p>
          <div class="emp-id-badge" id="finalEmpId">EMP-000000</div>
        </div>
      </div>

      <!-- Footer navigation -->
      <div class="form-footer" id="formFooter">
        <button type="button" class="btn btn-outline-nav btn-nav" id="btnBack"><i class="fa-solid fa-arrow-left me-1"></i>Back</button>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-primary btn-primary-nav btn-nav" id="btnNext">Next<i class="fa-solid fa-arrow-right ms-1"></i></button>
          <button type="submit" class="btn btn-submit btn-nav text-white d-none" id="btnSubmit"><i class="fa-solid fa-paper-plane me-1"></i>Submit Registration</button>
        </div>
      </div>

    </form>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script>
const steps = [
  {t:"Personal Info", d:"Identity details"},
  {t:"Contact & Address", d:"Reach & location"},
  {t:"Employment", d:"Role & department"},
  {t:"Education", d:"Background & skills"},
  {t:"Emergency Contact", d:"Safety contact"},
  {t:"Bank & Payroll", d:"Payment details"},
  {t:"Review & Submit", d:"Confirm & send"}
];

const FALLBACK_NATIONALITIES = [
  "Afghan","Albanian","Algerian","American","Andorran","Angolan","Argentine","Armenian","Australian",
  "Austrian","Azerbaijani","Bahamian","Bahraini","Bangladeshi","Barbadian","Belarusian","Belgian",
  "Belizean","Beninese","Bhutanese","Bolivian","Bosnian","Botswanan","Brazilian","British","Bruneian",
  "Bulgarian","Burkinabe","Burmese","Burundian","Cambodian","Cameroonian","Canadian","Cape Verdean",
  "Central African","Chadian","Chilean","Chinese","Colombian","Comoran","Congolese","Costa Rican",
  "Croatian","Cuban","Cypriot","Czech","Danish","Djiboutian","Dominican","Dutch","East Timorese",
  "Ecuadorian","Egyptian","Emirati","English","Equatorial Guinean","Eritrean","Estonian","Ethiopian",
  "Fijian","Filipino","Finnish","French","Gabonese","Gambian","Georgian","German","Ghanaian","Greek",
  "Grenadian","Guatemalan","Guinean","Guyanese","Haitian","Honduran","Hungarian","Icelandic","Indian",
  "Indonesian","Iranian","Iraqi","Irish","Israeli","Italian","Ivorian","Jamaican","Japanese","Jordanian",
  "Kazakhstani","Kenyan","Kiribati","Kuwaiti","Kyrgyz","Laotian","Latvian","Lebanese","Basotho","Liberian",
  "Libyan","Liechtensteiner","Lithuanian","Luxembourgish","Macedonian","Malagasy","Malawian","Malaysian",
  "Maldivian","Malian","Maltese","Marshallese","Mauritanian","Mauritian","Mexican","Micronesian",
  "Moldovan","Monacan","Mongolian","Montenegrin","Moroccan","Mozambican","Namibian","Nauruan","Nepalese",
  "New Zealander","Nicaraguan","Nigerien","Nigerian","North Korean","Norwegian","Omani","Pakistani",
  "Palauan","Panamanian","Papua New Guinean","Paraguayan","Peruvian","Polish","Portuguese","Qatari",
  "Romanian","Russian","Rwandan","Saint Lucian","Salvadoran","Samoan","Saudi Arabian","Scottish",
  "Senegalese","Serbian","Seychellois","Sierra Leonean","Singaporean","Slovak","Slovenian","Solomon Islander",
  "Somali","South African","South Korean","South Sudanese","Spanish","Sri Lankan","Sudanese","Surinamese",
  "Swazi","Swedish","Swiss","Syrian","Taiwanese","Tajik","Tanzanian","Thai","Togolese","Tongan",
  "Trinidadian","Tunisian","Turkish","Turkmen","Tuvaluan","Ugandan","Ukrainian","Uruguayan","Uzbekistani",
  "Vanuatuan","Venezuelan","Vietnamese","Welsh","Yemeni","Zambian","Zimbabwean"
];

function populateNationalitySelect(list, sourceLabel){
  const sel = document.getElementById('nationalitySelect');
  const status = document.getElementById('nationalityStatus');
  const unique = [...new Set(list)].sort((a,b)=>a.localeCompare(b));
  sel.innerHTML = '<option value="" selected disabled>Select…</option>' +
    unique.map(n=>`<option value="${n}">${n}</option>`).join('');
  if(status) status.textContent = sourceLabel;
}

async function loadNationalities(){
  try{
    const res = await fetch('https://restcountries.com/v3.1/all?fields=demonyms');
    if(!res.ok) throw new Error('Network response was not ok');
    const data = await res.json();
    const demonyms = data
      .map(c => c.demonyms && c.demonyms.eng && c.demonyms.eng.m)
      .filter(Boolean);
    if(demonyms.length){
      populateNationalitySelect(demonyms, '');
    } else {
      throw new Error('Empty demonyms list');
    }
  }catch(err){
  
    populateNationalitySelect(FALLBACK_NATIONALITIES, '');
  }
}
loadNationalities();

let current = 0;
const panes = document.querySelectorAll('.step-pane[data-step]');
const railSteps = document.getElementById('railSteps');
const railMobile = document.getElementById('railMobile');
const btnBack = document.getElementById('btnBack');
const btnNext = document.getElementById('btnNext');
const btnSubmit = document.getElementById('btnSubmit');
const form = document.getElementById('regForm');

function buildRail(){
  railSteps.innerHTML = steps.map((s,i)=>`
    <div class="rail-step" data-i="${i}">
      <div class="connector"></div>
      <div class="rail-num"><span class="numtext">${i+1}</span><i class="fa-solid fa-check d-none checkicon"></i></div>
      <div class="rail-label"><div class="t">${s.t}</div><div class="d">${s.d}</div></div>
    </div>`).join('');
  railMobile.innerHTML = steps.map((s,i)=>`<div class="dot" data-i="${i}"></div>`).join('');
}
buildRail();

function updateRail(){
  document.querySelectorAll('.rail-step').forEach(el=>{
    const i = +el.dataset.i;
    el.classList.remove('active','done');
    const num = el.querySelector('.numtext');
    const check = el.querySelector('.checkicon');
    if(i < current){ el.classList.add('done'); num.classList.add('d-none'); check.classList.remove('d-none'); }
    else { num.classList.remove('d-none'); check.classList.add('d-none'); if(i===current) el.classList.add('active'); }
  });
  document.querySelectorAll('.rail-mobile .dot').forEach(el=>{
    const i = +el.dataset.i;
    el.classList.remove('active','done');
    if(i < current) el.classList.add('done'); else if(i===current) el.classList.add('active');
  });
  document.getElementById('progressText').textContent = `Step ${current+1} of ${steps.length}`;
  const pct = Math.round((current)/(steps.length-1)*100);
  document.getElementById('progressBar').style.width = pct+'%';
  document.getElementById('progressPct').textContent = pct+'%';
}

function showStep(i){
  panes.forEach(p=>p.classList.remove('active'));
  document.querySelector(`.step-pane[data-step="${i}"]`).classList.add('active');
  btnBack.style.visibility = i===0 ? 'hidden' : 'visible';
  if(i === steps.length-1){
    btnNext.classList.add('d-none');
    btnSubmit.classList.remove('d-none');
    buildReview();
  } else {
    btnNext.classList.remove('d-none');
    btnSubmit.classList.add('d-none');
  }
  updateRail();
  window.scrollTo({top:0,behavior:'smooth'});
}

function currentPaneInputs(){
  const pane = document.querySelector(`.step-pane[data-step="${current}"]`);
  return pane.querySelectorAll('input,select,textarea');
}

btnNext.addEventListener('click', ()=>{
  const pane = document.querySelector(`.step-pane[data-step="${current}"]`);
  let valid = true;
  currentPaneInputs().forEach(inp=>{
    if(inp.hasAttribute('required') && !inp.checkValidity()) valid = false;
  });
  if(!valid){
    pane.classList.add('was-validated');
    return;
  }
  pane.classList.remove('was-validated');
  if(current < steps.length-1){ current++; showStep(current); }
});

btnBack.addEventListener('click', ()=>{
  if(current > 0){ current--; showStep(current); }
});

// clicking a completed rail step jumps back
railSteps.addEventListener('click', e=>{
  const stepEl = e.target.closest('.rail-step');
  if(!stepEl) return;
  const i = +stepEl.dataset.i;
  if(i < current){ current = i; showStep(current); }
});

// same-address checkbox
const sameAddr = document.getElementById('sameAddress');
const permBlock = document.getElementById('permanentBlock');
const permFields = document.querySelectorAll('.perm-field');
sameAddr.addEventListener('change', ()=>{
  const show = !sameAddr.checked;
  permBlock.style.display = show ? '' : 'none';
  permFields.forEach(f=>f.style.display = show ? '' : 'none');
});

function buildReview(){
  const groups = [
    {title:"Personal Information", icon:"fa-user", step:0},
    {title:"Contact & Address", icon:"fa-location-dot", step:1},
    {title:"Employment Details", icon:"fa-briefcase", step:2},
    {title:"Education & Experience", icon:"fa-graduation-cap", step:3},
    {title:"Emergency Contact", icon:"fa-phone", step:4},
    {title:"Bank & Payroll Details", icon:"fa-building-columns", step:5},
  ];
  let html = '';
  groups.forEach(g=>{
    const pane = document.querySelector(`.step-pane[data-step="${g.step}"]`);
    const fields = pane.querySelectorAll('[data-label]');
    let items = '';
    fields.forEach(f=>{
      if(f.tagName === 'LABEL') return;
      const label = f.dataset.label;
      let val = f.value ? f.value : '<span class="text-muted">—</span>';
      if(f.closest('.perm-field') && sameAddr.checked) return;
      items += `<div class="review-item"><div class="k">${label}</div><div class="v">${val}</div></div>`;
    });
    html += `<div class="review-section">
      <h6><span><i class="fa-solid ${g.icon} me-2"></i>${g.title}</span> <a class="edit-link float-end" onclick="jumpTo(${g.step})">Edit</a></h6>
      <div class="review-grid">${items}</div>
    </div>`;
  });
  document.getElementById('reviewOutput').innerHTML = html;
}
function jumpTo(i){ current = i; showStep(current); }

form.addEventListener('submit', e=>{
  e.preventDefault();
  const agree = document.getElementById('agreeCheck');
  if(!agree.checked){
    agree.classList.add('is-invalid');
    return;
  }
  const id = 'EMP-' + Math.floor(100000 + Math.random()*899999);
  document.getElementById('finalEmpId').textContent = id;
  panes.forEach(p=>p.classList.remove('active'));
  document.querySelector('.step-pane[data-step="success"]').classList.add('active');
  document.getElementById('formFooter').style.display = 'none';
  document.getElementById('rail').style.opacity = '.4';
  document.getElementById('rail').style.pointerEvents = 'none';
  window.scrollTo({top:0,behavior:'smooth'});
});

showStep(0);
</script>
</body>
</html>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
