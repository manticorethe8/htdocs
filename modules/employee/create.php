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

// Module 1 schema (extends the existing database — idempotent).
Module1::ensureSchema();

$step = min(10, max(1, intval($_GET['step'] ?? 1)));
$wizardKey = 'employee_wizard';
$error = '';
$success = '';

// Initialise wizard session storage
if (!isset($_SESSION[$wizardKey])) {
    $_SESSION[$wizardKey] = [];
}

// ── PER-STEP REQUIRED FIELD MAP ──────────────────────────────────────
$stepRequired = [
    1 => Module1::requiredStep1(), // Module 1 — Personal Information (spec R fields)
    2 => ['department_id' => 'Department', 'job_title_id' => 'Job Title', 'hire_date' => 'Hire Date'],
];

// ── STEP SUBMISSION HANDLER ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $clickedStep = null;
    if (!empty($_POST['clicked_step'])) {
        $clickedStep = intval($_POST['clicked_step']);
    }

    // Steps 1-9: validate required fields, accumulate data, then advance
    if ($step < 10) {
        // Only validate when clicking Next (clicked_step > current step)
        // Back button sends clicked_step < current step — skip validation
        $isGoingForward = ($clickedStep === null || $clickedStep > $step);

        if ($isGoingForward && isset($stepRequired[$step])) {
            $missing = [];
            foreach ($stepRequired[$step] as $field => $label) {
                if (empty($_POST[$field])) {
                    $missing[] = $label;
                }
            }
            if (!empty($missing)) {
                $error = 'Please fill in the required field' . (count($missing) > 1 ? 's' : '') . ': ' . implode(', ', $missing);
            }
        }

        if (!$error) {
            $stepData = $_POST;

            // ── Module 1 — step 1 extras ─────────────────────────────
            if ($step === 1) {
                // Repeatable sections: an absent key means "all rows removed"
                // — post an explicit empty array so stale session rows are cleared.
                foreach (Module1::repeatableKeys() as $rkey) {
                    if (!isset($stepData[$rkey])) {
                        $stepData[$rkey] = [];
                    }
                }

                // Equivalency / COC document uploads (one per qualification row).
                if (isset($_FILES['equivalency_doc']) && is_array($_FILES['equivalency_doc']['name'] ?? null)) {
                    $eduKeys = (isset($stepData['education']) && is_array($stepData['education']))
                        ? array_keys($stepData['education'])
                        : [];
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
                        if (!isset($stepData['education']) || !is_array($stepData['education'])) {
                            $stepData['education'] = [];
                        }
                        $eduKey = $eduKeys[$j] ?? $j;
                        if (!isset($stepData['education'][$eduKey]) || !is_array($stepData['education'][$eduKey])) {
                            $stepData['education'][$eduKey] = [];
                        }
                        $dir = UPLOADS_PATH . '/employees/';
                        if (!is_dir($dir)) {
                            @mkdir($dir, 0775, true);
                        }
                        $fname = 'equi_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['equivalency_doc']['tmp_name'][$j], $dir . $fname)) {
                            $stepData['education'][$eduKey]['equivalency_document_path'] = 'uploads/employees/' . $fname;
                        }
                    }
                }

                // Employee photograph is required (spec 1.1) — existing or new upload.
                if (!$error) {
                    $hasExistingPhoto = !empty($_SESSION[$wizardKey]['photo_path']);
                    $newPhoto = !empty($_FILES['photo']['tmp_name']);
                    if (!$hasExistingPhoto && !$newPhoto) {
                        $error = 'Employee Photograph is required.';
                    } elseif ($newPhoto) {
                        $pext = strtolower(pathinfo((string)$_FILES['photo']['name'], PATHINFO_EXTENSION));
                        if (!in_array($pext, ['jpg', 'jpeg', 'png'], true)) {
                            $error = 'Employee Photograph must be a JPG or PNG image.';
                        } elseif ((int)$_FILES['photo']['size'] > MAX_UPLOAD_SIZE_BYTES) {
                            $error = 'Employee Photograph must not exceed ' . (MAX_UPLOAD_SIZE_BYTES / 1024 / 1024) . ' MB.';
                        }
                    }
                }

                // Full Module 1 validation (1.1–1.5: formats, age ≥ 18,
                // spouse when married, passport/permit for foreign nationals,
                // repeatable rows, conditional equivalency rules …).
                if (!$error) {
                    foreach (Module1::repeatableKeys() as $rkey) {
                        if (isset($stepData[$rkey]) && is_array($stepData[$rkey])) {
                            $stepData[$rkey] = Module1::cleanRows($stepData[$rkey], $rkey);
                        }
                    }
                    $m1Errors = Module1::validateStep1($stepData);
                    if ($m1Errors) {
                        $error = Module1::formatErrors($m1Errors);
                    }
                }

                // National ID (Fayda/Kebele) — dedup across employees.
                if (!$error) {
                    $nid = trim((string)($stepData['national_id'] ?? ''));
                    $conflict = Module1::nationalIdDuplicate($nid);
                    if ($conflict !== null) {
                        $error = 'National ID is already used by employee ' . Helper::e($conflict) . '. Please use a different ID.';
                    }
                }
            }

            if (!$error) {
                foreach ($stepData as $key => $val) {
                    if ($key === 'step' || $key === 'clicked_step' || $key === 'photo_existing') continue;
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
                        if (!is_dir(UPLOADS_PATH . '/employees/')) {
                            @mkdir(UPLOADS_PATH . '/employees/', 0775, true);
                        }
                        if (move_uploaded_file($photo['tmp_name'], $dest)) {
                            $_SESSION[$wizardKey]['photo_path'] = 'uploads/employees/' . $fname;
                        }
                    }
                }
                // Go to whichever step the user clicked (Next or Back)
                $targetStep = $clickedStep ?? ($step + 1);
                header('Location: ' . BASE_URL . '/modules/employee/create.php?step=' . $targetStep);
                exit;
            }
        }
    }

    // Only step 10 runs the final save. Steps 1–9 either redirect above
    // (success) or render below with their own $error — they must not fall
    // through into the final-save logic.
    if ($step === 10) {

    // Step 10: final save — merge last-step POST data first
    foreach ($_POST as $key => $val) {
        if ($key === 'step' || $key === 'clicked_step' || $key === 'photo_existing') continue;
        $_SESSION[$wizardKey][$key] = $val;
    }

    $data = $_SESSION[$wizardKey];

    // ── PRE-SAVE CHECKS ──────────────────────────────────────────────
    $missingFields = [];
    if (empty($data['photo_path']))   $missingFields[] = 'Employee Photograph (Step 1)';
    if (empty($data['department_id'])) $missingFields[] = 'Department (Step 2)';
    if (empty($data['job_title_id']))  $missingFields[] = 'Job Title (Step 2)';
    if (empty($data['hire_date']))     $missingFields[] = 'Hire Date (Step 2)';

    if (!empty($missingFields)) {
        $error = 'Please complete the following required fields: ' . implode(', ', $missingFields) . '.';
    }

    // Duplicate email check (if email provided)
    if (!$error && !empty($data['email'])) {
        $existing = Database::fetchOne("SELECT employee_id FROM employees WHERE email = ? LIMIT 1", [$data['email']]);
        if ($existing) {
            $error = 'An employee with email "' . Helper::e($data['email']) . '" already exists (ID: ' . Helper::e($existing['employee_id']) . '). Please use a different email.';
        }
    }

    // Module 1 validation — identity, contact, family, emergency, education (1.1–1.5).
    if (!$error) {
        $m1Errors = Module1::validateStep1($data);
        if ($m1Errors) {
            $error = Module1::formatErrors($m1Errors);
        }
    }

    // National ID (Fayda/Kebele) — dedup across employees.
    if (!$error) {
        $nid = trim((string)($data['national_id'] ?? ''));
        $conflict = Module1::nationalIdDuplicate($nid);
        if ($conflict !== null) {
            $error = 'National ID is already used by employee ' . $conflict . '. Please use a different ID.';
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

            // 2. Insert employees (existing columns + Module 1 additions)
            $s = static function ($v) {
                return ($v === null || !is_string($v) || trim($v) === '') ? null : trim($v);
            };
            Database::query(
                "INSERT INTO employees
                 (employee_id, first_name, last_name, middle_name, father_name, grandfather_name,
                  amharic_full_name, title, email, work_email, phone,
                  date_of_birth, place_of_birth, gender, nationality, national_id,
                  passport_number, passport_expiry_date, work_permit_number, work_permit_expiry_date,
                  marital_status, address, residential_region, zone_subcity, woreda, house_number,
                  emergency_contact_name, emergency_contact_relationship, emergency_contact_phone,
                  emergency_contact_alternate_phone, emergency_contact_address,
                  spouse_full_name, spouse_date_of_birth, highest_qualification_level,
                  photo_path, department_id, job_title_id, job_grade_id, work_location_id,
                  hire_date, contract_type, contract_end_date, probation_end_date,
                  line_manager_id, employment_status, profile_completion_pct)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    $data['first_name'],
                    $data['last_name'],
                    $s($data['middle_name'] ?? null),
                    $s($data['father_name'] ?? null),
                    $s($data['grandfather_name'] ?? null),
                    $s($data['amharic_full_name'] ?? null),
                    $s($data['title'] ?? null),
                    !empty($data['email']) ? $data['email'] : null,
                    $s($data['work_email'] ?? null),
                    $s($data['phone'] ?? null),
                    !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
                    $s($data['place_of_birth'] ?? null),
                    !empty($data['gender']) ? $data['gender'] : null,
                    $s($data['nationality'] ?? null),
                    $s($data['national_id'] ?? null), // '' → NULL (unique index allows multiple NULLs)
                    $s($data['passport_number'] ?? null),
                    !empty($data['passport_expiry_date']) ? $data['passport_expiry_date'] : null,
                    $s($data['work_permit_number'] ?? null),
                    !empty($data['work_permit_expiry_date']) ? $data['work_permit_expiry_date'] : null,
                    !empty($data['marital_status']) ? $data['marital_status'] : null,
                    $s($data['address'] ?? null),
                    $s($data['residential_region'] ?? null),
                    $s($data['zone_subcity'] ?? null),
                    $s($data['woreda'] ?? null),
                    $s($data['house_number'] ?? null),
                    $s($data['emergency_contact_name'] ?? null),
                    $s($data['emergency_contact_relationship'] ?? null),
                    $s($data['emergency_contact_phone'] ?? null),
                    $s($data['emergency_contact_alternate_phone'] ?? null),
                    $s($data['emergency_contact_address'] ?? null),
                    ($data['marital_status'] ?? '') === 'married' ? $s($data['spouse_full_name'] ?? null) : null,
                    ($data['marital_status'] ?? '') === 'married' && !empty($data['spouse_date_of_birth']) ? $data['spouse_date_of_birth'] : null,
                    $s($data['highest_qualification_level'] ?? null),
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

            // 2b. Module 1 — repeatable sections (dependents, education,
            // languages, additional emergency contacts, training records)
            Module1::saveDependents($employeeId, is_array($data['dependents'] ?? null) ? $data['dependents'] : []);
            Module1::saveEducation($employeeId, is_array($data['education'] ?? null) ? $data['education'] : []);
            Module1::saveLanguages($employeeId, is_array($data['languages'] ?? null) ? $data['languages'] : []);
            Module1::saveEmergencyContacts($employeeId, is_array($data['emergency_contacts'] ?? null) ? $data['emergency_contacts'] : []);
            Module1::saveTrainings($employeeId, is_array($data['trainings'] ?? null) ? $data['trainings'] : []);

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
                        !empty($data['email']) ? $data['email'] : null,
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
                        !empty($data['email']) ? $data['email'] : $username . '@placeholder.local',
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
                'email'      => $data['email'] ?? '(none)',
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
            if (APP_DEBUG) {
                $error = 'Database error: ' . $e->getMessage();
            } else {
                $error = 'Failed to save employee. Please check all required fields and try again.';
            }
        } catch (Exception $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            error_log("[EMPLOYEE CREATE ERROR] " . $e->getMessage());
            if (APP_DEBUG) {
                $error = 'Error: ' . $e->getMessage();
            } else {
                $error = 'An unexpected error occurred. Please try again.';
            }
        }
    }
    } // end if ($step === 10)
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
    1  => ['label' => 'Personal',       'file' => 'personal.php',        'desc' => 'Identity, contact, and personal details'],
    2  => ['label' => 'Employment',     'file' => 'employment.php',      'desc' => 'Role, department, and contract'],
    3  => ['label' => 'Clinical',       'file' => 'clinical.php',        'desc' => 'Licenses and certifications'],
    4  => ['label' => 'Payroll',        'file' => 'payroll_info.php',    'desc' => 'Salary and bank details'],
    5  => ['label' => 'Attendance',     'file' => 'attendance_info.php', 'desc' => 'Shift and schedule settings'],
    6  => ['label' => 'Leave',          'file' => 'leave_info.php',      'desc' => 'Leave policy assignment'],
    7  => ['label' => 'Access',         'file' => 'access.php',          'desc' => 'System account and roles'],
    8  => ['label' => 'Compliance',     'file' => 'compliance.php',      'desc' => 'Health and background checks'],
    9  => ['label' => 'Documents',      'file' => 'documents.php',       'desc' => 'Upload contracts and IDs'],
    10 => ['label' => 'EMR',            'file' => 'emr_integration.php', 'desc' => 'EMR system integration'],
];

$progressPct = round(($step - 1) / 9 * 100);
$pageTitle = 'Create Employee';
$pageDescription = 'Step ' . $step . ' of 10 — New employee onboarding wizard.';

ob_start();
?>

<link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/employee_wizard.css">

<?php if ($error): ?>
  <div class="inline-alert error"><?php echo Helper::e($error); ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="inline-alert success"><?php echo Helper::e($success); ?></div>
<?php endif; ?>

<div class="emp-create-shell">

  <!-- Left Rail -->
  <div class="emp-rail">
    <h6>Registration Steps</h6>
    <div class="emp-rail-steps">
      <?php foreach ($tabs as $num => $tab): ?>
        <div class="emp-rail-step <?php echo $step > $num ? 'done' : ($step === $num ? 'active' : ''); ?>">
          <div class="emp-connector"></div>
          <div class="emp-rail-num">
            <?php echo $step > $num ? '✓' : $num; ?>
          </div>
          <div class="emp-rail-label">
            <div class="emp-rail-t"><?php echo Helper::e($tab['label']); ?></div>
            <div class="emp-rail-d"><?php echo Helper::e($tab['desc']); ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="emp-rail-progress">
      <div class="emp-progress-header">
        <span>Step <?php echo $step; ?> of 10</span>
        <span><?php echo $progressPct; ?>%</span>
      </div>
      <div class="emp-progress-bar"><span style="width:<?php echo $progressPct; ?>%"></span></div>
    </div>
  </div>

  <!-- Right Content -->
  <div class="emp-create-main">

    <!-- Mobile stepper -->
    <div class="emp-rail-mobile">
      <?php foreach ($tabs as $num => $tab): ?>
        <div class="emp-mobile-dot <?php echo $step > $num ? 'done' : ($step === $num ? 'active' : ''); ?>"></div>
      <?php endforeach; ?>
    </div>

    <form method="POST" action="" id="employee-wizard" enctype="multipart/form-data">
      <input type="hidden" name="clicked_step" id="clicked_step" value="">

      <div class="emp-card-form">
        <div class="step-eyebrow">Step <?php echo $step; ?> of 10</div>
        <h2 class="step-title"><?php echo Helper::e($tabs[$step]['label']); ?></h2>
        <p class="step-desc"><?php echo Helper::e($tabs[$step]['desc']); ?></p>

        <?php include __DIR__ . '/tabs/' . $tabs[$step]['file']; ?>

        <div class="emp-form-footer">
          <?php if ($step > 1): ?>
            <button type="submit" class="emp-btn-nav emp-btn-back" onclick="document.getElementById('clicked_step').value=<?php echo $step - 1; ?>">← Back</button>
          <?php else: ?>
            <span></span>
          <?php endif; ?>

          <?php if ($step < 10): ?>
            <button type="submit" class="emp-btn-nav emp-btn-next" onclick="if(!validateWizardNext())return false;document.getElementById('clicked_step').value=<?php echo $step + 1; ?>">Next →</button>
          <?php else: ?>
            <button type="submit" class="emp-btn-nav emp-btn-submit" onclick="document.getElementById('clicked_step').value=10" data-loading>✓ Save Employee</button>
          <?php endif; ?>
        </div>
      </div>
    </form>

  </div>
</div>

<script>
function validateWizardNext() {
    const step = <?php echo $step; ?>;
    const requiredMap = <?php echo json_encode([
        1 => array_keys($stepRequired[1] ?? []),
        2 => array_keys($stepRequired[2] ?? []),
    ]); ?>;

    const fields = requiredMap[step] || [];
    const missing = [];

    for (const name of fields) {
        const el = document.querySelector('[name="' + name + '"]');
        if (!el || !el.value.trim()) {
            let labelText = name;
            const labelEl = el?.closest('.form-group, .form-row')?.querySelector('label');
            if (labelEl) {
                labelText = labelEl.textContent.replace(' *', '').replace('Required', '').trim();
            }
            missing.push(labelText);
            if (el) {
                el.style.borderColor = '#e63946';
                el.addEventListener('input', function() { this.style.borderColor = ''; }, {once:true});
            }
        }
    }

    if (missing.length > 0) {
        alert('Please fill in the required field' + (missing.length > 1 ? 's' : '') + ': ' + missing.join(', '));
        return false;
    }

    // Module 1 — step 1 extras (photo, conditionals, repeatable rows, formats)
    if (step === 1) {
        const photoExisting = document.getElementById('photo_existing');
        const photoInput = document.querySelector('input[name="photo"]');
        const hasPhoto = (photoExisting && photoExisting.value === '1') || (photoInput && photoInput.files.length > 0);
        if (!hasPhoto) {
            alert('Employee Photograph is required.');
            return false;
        }
        if (typeof validateModule1Step1 === 'function' && !validateModule1Step1()) {
            return false;
        }
    }
    return true;
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
