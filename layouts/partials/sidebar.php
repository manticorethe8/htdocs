<?php


$currentScript = trim($_SERVER['SCRIPT_NAME'] ?? '', '/');
$navItems = [
    ['section' => 'Overview', 'items' => [
        ['icon' => '<i class="bi bi-grid-1x2"></i>', 'label' => 'Dashboard', 'perm' => null, 'file' => 'modules/dashboard/index.php'],
    ]],
    ['section' => 'WORKFORCE', 'items' => [
        ['icon' => '<i class="bi bi-people"></i>', 'label' => 'Employees', 'perm' => 'employee_view', 'file' => 'modules/employee/index.php'],
      //  ['icon' => '💰', 'label' => 'Payroll', 'perm' => 'payroll_view', 'file' => 'modules/payroll/index.php'],
      //  ['icon' => '⏰', 'label' => 'Attendance', 'perm' => 'attendance_view', 'file' => 'modules/attendance/index.php'],
       // ['icon' => '📅', 'label' => 'Leave', 'perm' => 'leave_view', 'file' => 'modules/leave/index.php'],
       // ['icon' => '📈', 'label' => 'Performance', 'perm' => 'performance_view', 'file' => 'modules/performance/index.php'],
       // ['icon' => '📝', 'label' => 'Recruitment', 'perm' => 'recruitment_view', 'file' => 'modules/recruitment/index.php'],
       // ['icon' => '🎓', 'label' => 'Training', 'perm' => 'training_view', 'file' => 'modules/training/index.php'],
    ]],
   /* ['section' => 'Clinical', 'items' => [
        ['icon' => '🏥', 'label' => 'Credentialing', 'perm' => 'credentialing_view', 'file' => 'modules/credentialing/index.php'],
        ['icon' => '✅', 'label' => 'Compliance', 'perm' => 'compliance_view', 'file' => 'modules/compliance/index.php'],
        ['icon' => '🔗', 'label' => 'EMR Integration', 'perm' => 'emr_view', 'file' => 'modules/emr/index.php'],
    ]],*/
 /*   ['section' => 'System', 'items' => [
        ['icon' => '🔐', 'label' => 'Access Management', 'perm' => 'access_view', 'file' => 'modules/access_management/index.php'],
        ['icon' => '🔔', 'label' => 'Alerts', 'perm' => null, 'file' => 'modules/alerts/index.php', 'badge' => ($alertCounts['critical'] + $alertCounts['warning']) ?: null],
    ]],*/
];

//if ($isMasterAdmin) {
  //  $navItems[] = ['section' => 'Master Admin', 'items' => [
    //    ['icon' => '⚙️', 'label' => 'Master Admin', 'perm' => null, 'file' => 'modules/master_admin/index.php'],
    //]];
//}

function isActiveRoute($itemFile, $currentScript) {
    return strpos($currentScript, $itemFile) !== false;
}

function canSeeItem($item, $isMasterAdmin) {
    if ($isMasterAdmin) return true;
    if (empty($item['perm'])) return true;
    return RBAC::hasPermission(null, $item['perm']);
}
?>
<style>
:root{
    --ink:#141A1F; --ink-2:#1D242B; --paper:#F4F5F2; --card:#FFFFFF;
    --border:#E4E3DC; --border-soft:#ECEBE3;
    --text:#1B1F23; --text-muted:#6E7269; --text-faint:#9A9C93;
    --emerald:#1F6F5C; --emerald-deep:#154F42; --emerald-tint:#E4EFEA;
    --ochre:#B3812F; --ochre-tint:#F6ECD8;
    --rose:#B04A3B;
    --sidebar-text:#B7BEB8; --sidebar-dim:#6D766F;
    --font-display:'Fraunces',serif; --font-body:'Inter',sans-serif; --font-mono:'IBM Plex Mono',monospace;
  }
.sidebar-foot{
    margin-top:auto;
    padding:1rem .75rem 1.35rem;
    border-top:1px solid #26324a;
  }
 .sidebar.collapsed .sidebar-brand{justify-content:center; padding:22px 0;}
  .brand-mark{
    width:40px; height:40px; border-radius:7px; ;
    display:flex; align-items:center; justify-content:center; flex-shrink:0; color:#fff;
  }
  .brand-name{font-family:var(--font-display); font-size:15.5px; color:#fff; font-weight:500; line-height:1.1;}
  .brand-sub{font-family:var(--font-body); font-size:10.5px; color:var(--sidebar-dim); letter-spacing:.6px; line-height:1.3;}
  .foot-icons{display:flex;justify-content:space-around;align-items:center;gap:.5rem;}
 .sidebar.collapsed .foot-icons{flex-direction:column;}
  .sidebar.collapsed .brand-name{
    display: none;
  }
  .sidebar.collapsed .brand-sub{
    display: none;
  }
  .sidebar-icon-btn{
    width:38px;height:38px;border-radius:9px;flex-shrink:0;
    display:flex;align-items:center;justify-content:center;
    background:#1B221D;border:1px solid #26324a;color:#B7C0D6;
    transition:.15s;
  }
 
 .sidebar-brand{display:flex; align-items:center; gap:10px; padding:22px; white-space:nowrap;}
    #collapse-btn{
    width:50%;  
    background:#1B221D; border:1px solid #29322A; border-radius:7px; color:#fff;
    padding:7px 0; cursor:pointer; font-family:var(--font-body); font-size:12px;
  }
  #collapse-btn:hover{color:#fff;}
  #sidebar.collapsed #collapse-btn .collapse-text{display:none;}

   @media (max-width: 991px) {
    .mobile-toggle { display: flex !important; }
    .breadcrumb-trail { display: none !important; }
  }
  .user-dropdown-toggle:hover { background: var(--bg-light); }
  .user-dropdown a:hover { background: var(--bg-light); }
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">


<aside id="sidebar" class="sidebar">

 

  <nav class="sidebar-nav">
    <?php foreach ($navItems as $navSection): ?>
      <?php
      $visibleItems = array_filter($navSection['items'], fn($item) => canSeeItem($item, $isMasterAdmin));
      if (empty($visibleItems)) continue;
      ?>
      <div class="nav-section">
        <div class="nav-section-title"><?php echo Helper::e($navSection['section']); ?></div>
        <?php foreach ($visibleItems as $item): ?>
          <a href="<?php echo BASE_URL . '/' . $item['file']; ?>"
             class="nav-item <?php echo isActiveRoute($item['file'], $currentScript) ? 'active' : ''; ?>">
            <span class="nav-icon"><?php echo $item['icon']; ?></span>
            <span class="nav-label"><?php echo Helper::e($item['label']); ?></span>
            <?php if (!empty($item['badge'])): ?>
              <span class="nav-badge"><?php echo $item['badge']; ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-foot">
    <div class="foot-icons">
      <button class="sidebar-icon-btn" id="fullscreenBtn" title="Full Screen"><i class="bi bi-arrows-fullscreen"></i></button>
       <button class="sidebar-icon-btn"  onclick="toggleSidebar()" id="collapse-btn"><i id="sidebarIcon" class="bi bi-chevron-left"></i><span class="collapse-text">Collapse</span></button>
     
</aside>

