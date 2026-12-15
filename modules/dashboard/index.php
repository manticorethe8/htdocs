<?php


require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/AlertEngine.php';
require_once __DIR__ . '/../../core/Helper.php';
require_once __DIR__ . '/../../core/RBAC.php';

Auth::requireAuth();

$role = Auth::role();
$isMA = Auth::isMasterAdmin();


try {
    $totalEmployees = Database::fetchOne("SELECT COUNT(*) as cnt FROM employees")['cnt'] ?? 0;
    $activeEmployees = Database::fetchOne("SELECT COUNT(*) as cnt FROM employees WHERE employment_status = 'active'")['cnt'] ?? 0;
    $pendingLeave = Database::fetchOne("SELECT COUNT(*) as cnt FROM leave_requests WHERE status = 'pending'")['cnt'] ?? 0;
    $alertCounts = AlertEngine::getAlertCounts();
    $totalAlerts = array_sum($alertCounts);

    // Department breakdown for charts
    $deptData = Database::fetchAll(
        "SELECT d.department_name, COUNT(e.employee_id) as count
         FROM departments d
         LEFT JOIN employees e ON d.id = e.department_id AND e.employment_status = 'active'
         GROUP BY d.id, d.department_name
         ORDER BY count DESC
         LIMIT 10"
    );

    // Monthly leave trend
    $leaveTrend = Database::fetchAll(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
         FROM leave_requests
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
         GROUP BY month
         ORDER BY month"
    );

    // Recent activity
    $recentActivity = Database::fetchAll(
        "SELECT at.*, su.username, su.first_name, su.last_name
         FROM audit_trail at
         LEFT JOIN system_users su ON at.performed_by = su.id
         ORDER BY at.performed_at DESC
         LIMIT 10"
    );

    // Active alerts
    $activeAlerts = Database::fetchAll(
        "SELECT * FROM system_alerts WHERE is_resolved = 0 ORDER BY triggered_at DESC LIMIT 10"
    );
} catch (PDOException $e) {
    error_log("[DASHBOARD ERROR] " . $e->getMessage());
    $totalEmployees = $activeEmployees = $pendingLeave = $totalAlerts = 0;
    $deptData = $leaveTrend = $recentActivity = $activeAlerts = [];
}

$pageTitle = 'Dashboard';
//$pageDescription = 'Welcome back, ' . Helper::e(Auth::user()['first_name'] ?? 'User') . '.';

ob_start();
?>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

 <style>
body{
  background-color: #F3F5F9;
}

.dashboard-summary{
  top: 0;
    border-radius:8px;
    display:flex;
    justify-content:space-between;
    flex-wrap:wrap;
    overflow:hidden;
    box-shadow:0 3px 12px rgba(0,0,0,.08);

    
}

.summary-card{
  background-color: #f7f7f7e0;
    flex:1;
    min-width:220px;
    padding:18px 20px;
    border-right:1px solid #d9d9d9;
    transition:.3s;
    
}

.summary-card:hover{
    background:#f8f9fa;
    transform:translateY(-3px);
}

.title{
    color:#6c7a89;
    font-size:18px;
    margin-bottom:8px;
}

.title i{
    font-size:14px;
    margin-right:6px;
}

.number{
    font-size:40px;
    font-weight:700;
    margin:0;
    line-height:1;
}

.change{
    margin-top:10px;
    font-size:16px;
}

.up{
    color:#16a085;
}

.down{
    color:#e74c3c;
}

@media(max-width:992px){

    .summary-card{
        min-width:50%;
        border-bottom:1px solid #ddd;
    }

}

@media(max-width:576px){

    .summary-card{
        min-width:100%;
        border-right:none;
    }

}

</style>
</head>

<div class="container-fluid pt-0 mt-0 px-0">

 <?php if ($isMA || RBAC::hasPermission($role, 'employee_view')): ?>
    <div class="dashboard-summary">

        <!-- Card -->
        <div class="summary-card">
            <div class="title">
                <i class="fas fa-user"></i>
                Total Employees
            </div>

            <h1 class="number text-secondary" id="live"><?php echo number_format($totalEmployees); ?></h1>

            <div class="change up">
                <i class="fas fa-caret-up"></i> <?php echo number_format($activeEmployees); ?> active
            </div>
        </div>
<?php endif; ?>
<?php if ($isMA || RBAC::hasPermission($role, 'leave_view')): ?>
        <div class="summary-card">
            <div class="title">
                <i class="fas fa-calendar"></i>
                Pending Leave
            </div>

            <h1 class="number text-secondary" id="notice"><?php echo number_format($pendingLeave); ?></h1>

            <div class="change up">
                <i class="fas fa-caret-up"></i> <?php echo $pendingLeave; ?> Awaiting approval
            </div>
        </div>
<?php endif; ?>
        <?php if ($isMA || RBAC::hasPermission($role, 'compliance_view')): ?>
        <div class="summary-card">
            <div class="title">
                <i class="fas fa-bell"></i>
                Critical Alerts
            </div>

            <h1 class="number text-success" id="male"><?php echo number_format($alertCounts['critical']); ?></h1>

            <div class="change up">
                <i class="fas fa-caret-up"></i> <?php echo $alertCounts['critical']; ?> Require attention
            </div>
        </div>
<?php endif; ?>
        <!-- Card -->
        <div class="summary-card">
            <div class="title">
                <i class="fas fa-triangle-exclamation"></i>
                Open Alerts
            </div>

            <h1 class="number text-secondary" id="female"><?php echo number_format($totalAlerts); ?></h1>

            <div class="change down">
                <i class="fas fa-caret-down"></i> All categories
            </div>
        </div>

        
    </div>

</div>




<script>
document.addEventListener('DOMContentLoaded', () => {
  // Department chart
  const deptCtx = document.getElementById('deptChart');
  if (deptCtx) {
    EMDMCharts.bar('deptChart',
      <?php echo json_encode(array_column($deptData, 'department_name')); ?>,
      [{
        label: 'Employees',
        data: <?php echo json_encode(array_map('intval', array_column($deptData, 'count'))); ?>,
        backgroundColor: '#1b3a6b',
        borderRadius: 6
      }]
    );
  }

  // Leave trend chart
  const leaveCtx = document.getElementById('leaveTrendChart');
  if (leaveCtx) {
    EMDMCharts.line('leaveTrendChart',
      <?php echo json_encode(array_column($leaveTrend, 'month')); ?>,
      [{
        label: 'Leave Requests',
        data: <?php echo json_encode(array_map('intval', array_column($leaveTrend, 'count'))); ?>,
        borderColor: '#2e86ab',
        backgroundColor: 'rgba(46, 134, 171, 0.1)',
        fill: true
      }]
    );
  }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
