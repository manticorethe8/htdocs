<?php
/**
 * Breadcrumb Partial
 * Washington Healthcare EMDM
 * Dynamic breadcrumb built from current route path.
 */

$breadcrumbs = [['label' => 'Home', 'url' => BASE_URL . '/modules/dashboard/index.php']];

// Build breadcrumb from actual script path for direct-access mode
$scriptPath = trim($_SERVER['SCRIPT_NAME'] ?? '', '/');

// Map file paths back to route segments for breadcrumb display
$fileToRoute = [
    'modules/dashboard/index.php'           => ['dashboard'],
    'modules/employee/index.php'            => ['employees'],
    'modules/employee/create.php'           => ['employees', 'create employee'],
    'modules/employee/registerme.php'        => ['employees', 'create employee'],
    'modules/employee/search.php'           => ['employees', 'search'],
    'modules/employee/view.php'             => ['employee', 'view'],
    'modules/employee/edit.php'             => ['employee', 'edit'],
    'modules/payroll/index.php'             => ['payroll'],
    'modules/payroll/salary_structure.php'  => ['payroll', 'salary-structure'],
    'modules/payroll/run_payroll.php'       => ['payroll', 'run'],
    'modules/payroll/payslip.php'           => ['payroll', 'payslip'],
    'modules/payroll/allowances.php'        => ['payroll', 'allowances'],
    'modules/payroll/overtime.php'          => ['payroll', 'overtime'],
    'modules/payroll/reports.php'           => ['payroll', 'reports'],
    'modules/attendance/index.php'          => ['attendance'],
    'modules/attendance/timesheet.php'      => ['attendance', 'timesheet'],
    'modules/attendance/shifts.php'         => ['attendance', 'shifts'],
    'modules/attendance/roster.php'         => ['attendance', 'roster'],
    'modules/attendance/biometric_sync.php' => ['attendance', 'biometric'],
    'modules/attendance/reports.php'        => ['attendance', 'reports'],
    'modules/leave/index.php'               => ['leave'],
    'modules/leave/apply.php'               => ['leave', 'apply'],
    'modules/leave/approve.php'             => ['leave', 'approve'],
    'modules/leave/policies.php'            => ['leave', 'policies'],
    'modules/leave/balances.php'            => ['leave', 'balances'],
    'modules/leave/calendar.php'            => ['leave', 'calendar'],
    'modules/performance/index.php'         => ['performance'],
    'modules/performance/kpi.php'           => ['performance', 'kpi'],
    'modules/performance/evaluation.php'    => ['performance', 'evaluation'],
    'modules/performance/review.php'        => ['performance', 'review'],
    'modules/performance/reports.php'       => ['performance', 'reports'],
    'modules/recruitment/index.php'         => ['recruitment'],
    'modules/recruitment/job_posting.php'   => ['recruitment', 'jobs'],
    'modules/recruitment/applicants.php'    => ['recruitment', 'applicants'],
    'modules/recruitment/interview.php'     => ['recruitment', 'interview'],
    'modules/recruitment/offer_letter.php'  => ['recruitment', 'offer'],
    'modules/recruitment/onboarding.php'    => ['recruitment', 'onboarding'],
    'modules/recruitment/checklist.php'     => ['recruitment', 'checklist'],
    'modules/training/index.php'            => ['training'],
    'modules/training/programs.php'         => ['training', 'programs'],
    'modules/training/certifications.php'   => ['training', 'certifications'],
    'modules/training/cme_tracker.php'      => ['training', 'cme'],
    'modules/training/renewals.php'         => ['training', 'renewals'],
    'modules/training/reports.php'          => ['training', 'reports'],
    'modules/self_service/index.php'        => ['self-service'],
    'modules/self_service/my_profile.php'   => ['self-service', 'profile'],
    'modules/self_service/my_payslips.php'  => ['self-service', 'payslips'],
    'modules/self_service/my_leave.php'     => ['self-service', 'leave'],
    'modules/self_service/my_attendance.php'=> ['self-service', 'attendance'],
    'modules/self_service/my_documents.php' => ['self-service', 'documents'],
    'modules/self_service/my_certifications.php' => ['self-service', 'certifications'],
    'modules/credentialing/index.php'       => ['credentialing'],
    'modules/credentialing/licenses.php'    => ['credentialing', 'licenses'],
    'modules/credentialing/privileges.php'  => ['credentialing', 'privileges'],
    'modules/credentialing/verification.php'=> ['credentialing', 'verification'],
    'modules/compliance/index.php'          => ['compliance'],
    'modules/compliance/health_records.php' => ['compliance', 'health'],
    'modules/compliance/vaccinations.php'   => ['compliance', 'vaccinations'],
    'modules/compliance/background_check.php'=> ['compliance', 'background'],
    'modules/compliance/incidents.php'      => ['compliance', 'incidents'],
    'modules/emr/index.php'                 => ['emr'],
    'modules/emr/sync.php'                  => ['emr', 'sync'],
    'modules/emr/mapping.php'               => ['emr', 'mapping'],
    'modules/emr/suspension.php'            => ['emr', 'suspension'],
    'modules/emr/provider_registry.php'     => ['emr', 'providers'],
    'modules/access_management/index.php'   => ['access'],
    'modules/access_management/users.php'   => ['access', 'users'],
    'modules/access_management/roles.php'   => ['access', 'roles'],
    'modules/access_management/permissions.php' => ['access', 'permissions'],
    'modules/access_management/audit_log.php'=> ['access', 'audit'],
    'modules/alerts/index.php'              => ['alerts'],
    'modules/alerts/notifications.php'      => ['alerts', 'notifications'],
    'modules/master_admin/index.php'        => ['master-admin'],
    'modules/master_admin/system_config.php'=> ['master-admin', 'config'],
    'modules/master_admin/system_health.php'=> ['master-admin', 'health'],
    'modules/master_admin/module_control.php'=> ['master-admin', 'modules'],
    'modules/master_admin/audit_full.php'   => ['master-admin', 'audit'],
    'modules/master_admin/backup_restore.php'=> ['master-admin', 'backup'],
    'modules/master_admin/alert_config.php' => ['master-admin', 'alerts'],
    'modules/master_admin/user_management/index.php'    => ['master-admin', 'users'],
    'modules/master_admin/user_management/create_user.php'=> ['master-admin', 'users', 'create'],
    'modules/master_admin/user_management/view_user.php'  => ['master-admin', 'users', 'view'],
    'modules/master_admin/user_management/edit_user.php'  => ['master-admin', 'users', 'edit'],
    'modules/master_admin/role_management/index.php'      => ['master-admin', 'roles'],
    'modules/master_admin/role_management/create_role.php'=> ['master-admin', 'roles', 'create'],
    'modules/master_admin/role_management/edit_role.php'  => ['master-admin', 'roles', 'edit'],
    'modules/master_admin/role_management/delete_role.php'=> ['master-admin', 'roles', 'delete'],
    'modules/master_admin/role_management/assign_role.php'=> ['master-admin', 'roles', 'assign'],
    'modules/master_admin/role_management/revoke_role.php'=> ['master-admin', 'roles', 'revoke'],
    'modules/master_admin/role_management/permission_matrix.php'=> ['master-admin', 'permissions', 'matrix'],
    'modules/master_admin/permission_management/index.php'      => ['master-admin', 'permissions'],
    'modules/master_admin/permission_management/create_permission.php'=> ['master-admin', 'permissions', 'create'],
    'modules/master_admin/permission_management/edit_permission.php'  => ['master-admin', 'permissions', 'edit'],
    'modules/master_admin/permission_management/grant_permission.php' => ['master-admin', 'permissions', 'grant'],
    'modules/master_admin/permission_management/revoke_permission.php'=> ['master-admin', 'permissions', 'revoke'],
];

$segments = [];
foreach ($fileToRoute as $file => $routeSegments) {
    if (strpos($scriptPath, $file) !== false) {
        $segments = $routeSegments;
        break;
    }
}

// Build reverse map: route string => file path
$routeToFile = [];
foreach ($fileToRoute as $file => $routeSegments) {
    $routeToFile[join('/', $routeSegments)] = $file;
}

if (empty($segments)) {
    // Fallback: derive from script name
    $scriptName = trim($_SERVER['SCRIPT_NAME'] ?? '', '/');
    $scriptParts = explode('/', $scriptName);
    // Remove 'modules' prefix if present
    if ($scriptParts[0] === 'modules') {
        array_shift($scriptParts);
    }
    $segments = $scriptParts;
}

$labelMap = [
    'dashboard' => 'Dashboard',
    'employees' => 'Employees',
    'employee' => 'Employee',
    'payroll' => 'Payroll',
    'attendance' => 'Attendance',
    'leave' => 'Leave',
    'performance' => 'Performance',
    'recruitment' => 'Recruitment',
    'training' => 'Training',
    'self-service' => 'Self Service',
    'credentialing' => 'Credentialing',
    'compliance' => 'Compliance',
    'emr' => 'EMR Integration',
    'access' => 'Access Management',
    'alerts' => 'Alerts',
    'notifications' => 'Notifications',
    'master-admin' => 'Master Admin',
    'users' => 'Users',
    'roles' => 'Roles',
    'permissions' => 'Permissions',
    'config' => 'System Config',
    'health' => 'System Health',
];

$builtPath = '';
foreach ($segments as $segment) {
    if (empty($segment)) continue;
    $builtPath .= '/' . $segment;
    $label = $labelMap[$segment] ?? ucfirst(str_replace(['-', '_'], ' ', $segment));
    $routeKey = ltrim($builtPath, '/');
    $filePath = $routeToFile[$routeKey] ?? '';
    $url = $filePath ? BASE_URL . '/' . $filePath : '#';
    $breadcrumbs[] = [
        'label' => $label,
        'url' => $url,
        'active' => end($segments) === $segment
    ];
}

// Don't show breadcrumb on dashboard
if (count($breadcrumbs) <= 2 && $breadcrumbs[1]['label'] === 'Dashboard') {
    return;
}
?>

<nav aria-label="breadcrumb" style="padding: 12px var(--gap-section); background: var(--white); border-bottom: 1px solid var(--border);">
  <ol style="display: flex; align-items: center; gap: 8px; list-style: none; margin: 0; padding: 0; font-size: 0.8125rem; color: var(--text-muted);">
    <?php foreach ($breadcrumbs as $i => $crumb): ?>
      <li style="display: flex; align-items: center; gap: 8px;">
        <?php if ($i > 0): ?>
          <span style="color: var(--border);">/</span>
        <?php endif; ?>
        <?php if (!empty($crumb['active'])): ?>
          <span style="color: var(--text-dark); font-weight: 500;"><?php echo Helper::e($crumb['label']); ?></span>
        <?php else: ?>
          <a href="<?php echo $crumb['url']; ?>" style="color: var(--text-muted); text-decoration: none;"><?php echo Helper::e($crumb['label']); ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
