<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/AlertEngine.php';
require_once __DIR__ . '/../../core/Helper.php';
require_once __DIR__ . '/../../core/RBAC.php';

Auth::requireAuth();

$role = Auth::role();
$isMA = Auth::isMasterAdmin();
$userId = Auth::id();

$search = trim($_GET['search'] ?? '');
$deptFilter = $_GET['department'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;

// Build query with RBAC
$where = ['1=1'];
$params = [];

if (!$isMA && $role === 'DEPT_HEAD') {
    // DEPT_HEAD sees only their department
    $headDept = Database::fetchOne(
        "SELECT department_id FROM employees WHERE system_user_id = ? LIMIT 1",
        [$userId]
    );
    if ($headDept && $headDept['department_id']) {
        $where[] = "e.department_id = ?";
        $params[] = $headDept['department_id'];
    }
}

if ($search) {
    $where[] = "(e.first_name LIKE ? OR e.father_name LIKE ? OR e.employee_id LIKE ? OR e.email LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($deptFilter) {
    $where[] = "e.department_id = ?";
    $params[] = $deptFilter;
}

if ($statusFilter) {
    $where[] = "e.employment_status = ?";
    $params[] = $statusFilter;
}

$whereSql = implode(' AND ', $where);

try {
    $countRow = Database::fetchOne("SELECT COUNT(*) as cnt FROM employees e WHERE {$whereSql}", $params);
    $total = $countRow['cnt'] ?? 0;

    $offset = ($page - 1) * $perPage;
    $employees = Database::fetchAll(
        "SELECT e.*, d.department_name, jt.title_name
         FROM employees e
         LEFT JOIN departments d ON e.department_id = d.id
         LEFT JOIN job_titles jt ON e.job_title_id = jt.id
         WHERE {$whereSql}
         ORDER BY e.created_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );

    $departments = Database::fetchAll("SELECT id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
} catch (PDOException $e) {
    error_log("[EMPLOYEE LIST ERROR] " . $e->getMessage());
    $employees = [];
    $total = 0;
    $departments = [];
}

$pageTitle = 'Employees';
$pageDescription = 'Employee master data management.';

ob_start();
?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>

  body{
      background-color:#f6f7fa;
    
    font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
  }
  .page-wrap{ margin: 10px auto; padding: 0 16px 60px; }
  .header-card{
    

    
    
    margin-bottom: 15px;
    
  }
  
  .header-card h3{ font-weight: 700; margin-bottom: 2px; }
  .header-card p{ opacity: .85; margin-bottom: 0; font-size: .92rem; }

  .toolbar-card, .table-card{
    background: #fff;
    border-radius: 14px;
    border: 1px solid #eceef4;
    box-shadow: 0 2px 10px rgba(20,20,43,0.04);
  }
  .toolbar-card{ padding: 18px 20px; margin-bottom: 20px; }

  .form-control, .form-select{
    border-radius: 8px;
    border: 1px solid #e2e4ec;
  }
  .form-control:focus, .form-select:focus{
    border-color: var(--brand);
    box-shadow: 0 0 0 .2rem rgba(79,70,229,.15);
  }
  .search-input-wrap{ position: relative; }
  .search-input-wrap i{
    position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9aa0b4;
  }
  .search-input-wrap input{ padding-left: 34px; }

  .btn-brand{
    background: #3f5485; border-color:navy; color:#fff;
    border-radius: 8px; font-weight: 500;
  }
  .btn-csv{
     background: #3f5485; border-color:navy; color:#fff;
    border-radius: 8px; font-weight: 500;
  }
  .btn-csv:hover{ background: #2a395c; text-decoration: none; color:#fff; }
  .btn-brand:hover{ background: #2a395c; text-decoration: none; color:#fff; }
  .btn-outline-soft{
    border-radius: 8px; border: 1px solid #dfe1ea; color:#3b3f52; background:#fff; font-weight:500;
  }
  .btn-outline-soft:hover{ background:#f1f2fa; }

  .table-card{ overflow: hidden; }
  table.table{ margin-bottom: 0; }
  thead th{
    background: #f8f9fc;
    color: #565a72;
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    font-weight: 700;
    border-bottom: 1px solid #eceef4;
    padding: 14px 16px;
    white-space: nowrap;
  }
  tbody td{
    padding: 14px 16px;
    vertical-align: middle;
    border-bottom: 1px solid #f1f2f7;
    font-size: .92rem;
    color: #2c2f3d;
  }
  tbody tr:hover{ background: #fafbff; }
  tbody tr:last-child td{ border-bottom: none; }

  .emp-cell{ display:flex; align-items:center; gap:10px; }
  .avatar{
    width:36px; height:36px; border-radius:50%;
    background: linear-gradient(135deg,#818cf8,#4f46e5);
    color:#fff; display:flex; align-items:center; justify-content:center;
    font-weight:700; font-size:.8rem; flex-shrink:0;
  }
  .emp-name{ font-weight:600; color:#1f2233; line-height:1.1; }
  .emp-email{ font-size:.78rem; color:#8a8fa3; }

  .badge-status{
    font-size:.72rem; font-weight:600; padding:5px 10px; border-radius: 20px;
  }
  .status-active{ background:#e6f8ee; color:#1a9e5c; }
  .status-onleave{ background:#fff5e0; color:#b8860b; }
  .status-inactive{ background:#fde8e8; color:#d64545; }

  .badge-id{
    background:#eef0fb; color:#4f46e5; font-weight:600; font-size:.78rem;
    padding:4px 9px; border-radius:6px;
  }

  .action-btn{
    width:32px; height:32px; border-radius:8px; border:1px solid #e5e6ee;
    background:#fff; color:#6b6f85; display:inline-flex; align-items:center; justify-content:center;
    margin-left:4px; font-size:.8rem;
  }
  .action-btn:hover{ background:#f1f2fa; color:#4f46e5; }
  .action-btn.text-danger:hover{ color:#d64545 !important; background:#fdeeee; }

  .table-footer{
    display:flex; justify-content:space-between; align-items:center;
    padding:14px 20px; font-size:.85rem; color:#8a8fa3; border-top:1px solid #f1f2f7;
  }
  .empty-state{ text-align:center; padding:50px 20px; color:#9aa0b4; }
  .modal-content{ border-radius:14px; border:none; }
  .modal-header{ border-bottom:1px solid #f1f2f7; }
  .modal-footer{ border-top:1px solid #f1f2f7; }

</style>
<div class="container-fluid pt-0 mt-0 px-0 page-wrap">

  <div class="header-card d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
      
    </div>
    <div class="d-flex gap-2">
      <?php if ($isMA || RBAC::hasPermission($role, 'employee_create')): ?>
          <a href="<?php echo BASE_URL . '/modules/employee/create.php'; ?>" class="btn btn-brand">+ Create Employee</a>
        <?php endif; ?>
      <button style="color: white;" class="btn btn-csv fw-semibold" id="exportCsvBtn"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
      <button style="color: white;"  class="btn btn-csv fw-semibold" id="exportPdfBtn"><i class="fa-solid fa-file-pdf me-1"></i> Export PDF</button>
      
      
    </div>
  </div>

  <div class="toolbar-card">
    <div class="row g-2 align-items-center">
      <div class="col-md-4">
        <div class="search-input-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" class="form-control" id="searchName" placeholder="Search by name or ID...">
        </div>
      </div>
      <div class="col-md-4">
        <select class="form-select" id="filterDepartment">
           <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo $deptFilter == $d['id'] ? 'selected' : ''; ?>><?php echo Helper::e($d['department_name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <select class="form-select" id="filterStatus">
           <option value="">All Status</option>
          <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
          <option value="on_leave" <?php echo $statusFilter === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
          <option value="suspended" <?php echo $statusFilter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
          <option value="terminated" <?php echo $statusFilter === 'terminated' ? 'selected' : ''; ?>>Terminated</option>
        </select>
      </div>
      
    </div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Employee</th>
            <th>ID</th>
            <th>Department</th>
            <th>Job Title</th>
            <th>Status</th>
            <th>Hire Date</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody id="employeeTableBody">
          <?php foreach ($employees as $emp): ?>
            <tr>

            <td>
               <div class="emp-cell">
                 <div class="avatar"><?php echo strtoupper(substr($emp['first_name'], 0, 1) . substr($emp['father_name'], 0, 1)); ?>
                </div>
                <div>
                <div class="emp-name"><?php echo Helper::e($emp['first_name'] . ' ' . $emp['father_name']); ?></div>
              <div class="emp-email"><?php echo Helper::e($emp['email']); ?></div>
            </div>
          </div>
            </td>

<td>
  <span class="badge-id"><?php echo Helper::e($emp['employee_id']); ?></span>
</td>
 <td><?php echo Helper::e($emp['department_name'] ?? 'N/A'); ?></td>
        <td><?php echo Helper::e($emp['title_name'] ?? 'N/A'); ?></td>
        <td>
              <?php
              $statusBadges = [
                'active' => 'badge-success',
                'on_leave' => 'badge-secondary',
                'suspended' => 'badge-warning',
                'terminated' => 'badge-light',
                'retired' => 'badge-light',
              ];
              ?>
              <span class="badge-status <?php echo $statusBadges[$emp['employment_status']] ?? 'badge-light'; ?>"><?php echo ucfirst(str_replace('_', ' ', $emp['employment_status'])); ?></span>
            </td>
          
        <td><?php echo Helper::formatDate($emp['hire_date']); ?></td>
      <td style="text-align:right;">
<a href="<?php echo BASE_URL . '/modules/employee/view.php?id='; ?><?php echo urlencode($emp['employee_id']); ?>" class="btn btn-sm btn-outline-primary">View</a>
                <?php if ($isMA || RBAC::hasPermission($role, 'employee_edit')): ?>
                  <a href="<?php echo BASE_URL . '/modules/employee/edit.php?id='; ?><?php echo urlencode($emp['employee_id']); ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <?php endif; ?>

      
        </td>
      
            
      
          </tr>
        <?php endforeach; ?>
        <?php if (empty($employees)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No employees found.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <span id="resultCount">Showing <?php echo count($employees); ?> of <?php echo $total; ?></span>
      <span>
<?php
        $totalPages = max(1, ceil($total / $perPage));
        $prev = max(1, $page - 1);
        $next = min($totalPages, $page + 1);
        ?>
        <a href="?page=<?php echo $prev; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $deptFilter; ?>&status=<?php echo $statusFilter; ?>" class="pagination-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">Prev</a>
        <span class="pagination-btn active"><?php echo $page; ?> / <?php echo $totalPages; ?></span>
        <a href="?page=<?php echo $next; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $deptFilter; ?>&status=<?php echo $statusFilter; ?>" class="pagination-btn <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">Next</a>
      


      </span>
    </div>
  </div>
 
</div>


<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
