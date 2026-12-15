<?php

$unreadNotifCount = 0;
try {
    $notifCount = Database::fetchOne(
        "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0",
        [Auth::id()]
    );
    $unreadNotifCount = $notifCount['cnt'] ?? 0;
} catch (PDOException $e) {
    error_log("[TOPBAR ERROR] Failed to get notification count: " . $e->getMessage());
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
.text-warn{
  background:none; border:none; color:#6E7269;
}
.bell-dot{
    position:absolute; top:6px; right:3px; width:8px; height:8px; border-radius:50%;
    background:#B04A3B; border:2px solid #FFFFFF;
  }

</style>
<header class="topbar" style="position:sticky;top:0;z-index:900;height:64px; min-height:64px;background:#FFFFFF;border-bottom:1px solid #E4E3DC;display:flex;align-items:center;justify-content:space-between;padding:0 var(--gap-section);">
  <div class="topbar-left" style="display:flex;align-items:center;gap:var(--gap-element);">
  
    <button class="icon-btn" id="hamburgerBtn" title="Toggle sidebar" onclick="toggleSidebar()">
      <i class="bi bi-list"></i>
    </button>
    <div class="breadcrumb-trail" style="display:flex;align-items:center;gap:6px;font-size:0.875rem;color:black;">
      <span>Home</span>
      <span style="color:black;">/</span>
      <span style="color:var(--text-dark);font-weight:500;"><?php echo Helper::e($pageTitle); ?></span>
    </div>
  </div>

  <div class="topbar-right" style="display:flex;align-items:center;gap:var(--gap-element);">
    <!-- Notification Bell -->
    <a href="<?php echo BASE_URL . '/modules/alerts/notifications.php'; ?>" class="notif-bell" aria-label="Notifications">
      <i class="bi bi-bell text-warn" style="font-size:18px;"></i><span class="bell-dot"></span>
      <?php if ($unreadNotifCount > 0): ?>
        <span class="notif-bell-badge"><?php echo $unreadNotifCount > 99 ? '99+' : $unreadNotifCount; ?></span>
      <?php endif; ?>
    </a>
 <div style="width:1px;height:24px;background:#E4E3DC;"></div>

    <div class="user-dropdown" style="position:relative;">
      <button type="button" class="user-dropdown-toggle" onclick="this.nextElementSibling.classList.toggle('d-none')" style="display:flex;align-items:center;gap:10px;background:none;border:none;cursor:pointer;padding:6px 10px;border-radius:var(--button-radius);transition:background var(--transition-fast);">
      
      
      
      <div class="user-mini-avatar" style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;">
          <?php echo strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? 'S', 0, 1)); ?>
        </div>
        <div style="text-align:left;line-height:1.2;">
          <div style="font-family:var(--font-body); font-size:12.5px; font-weight:600; color:var(--text); line-height:1.1;"><?php echo Helper::e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></div>
          <div style="font-family:var(--font-body); font-size:10.5px; color:var(--text-faint);"><?php echo Helper::e($user['role_name'] ?? 'User'); ?></div>
        </div>
        
        <span style="font-size:0.75rem;color:var(--text-muted);"><i class="bi bi-chevron-expand" style="color:var(--text-faint); font-size:12px;"></i></span>
      </button>

      <div class="d-none" style="position:absolute;top:calc(100% + 6px);right:0;width:200px;background:var(--white);border-radius:var(--card-radius);box-shadow:var(--shadow-lg);border:1px solid var(--border);overflow:hidden;z-index:1000;">
        <a href="<?php echo BASE_URL . '/modules/self_service/my_profile.php'; ?>" style="display:block;padding:10px 16px;font-size:0.875rem;color:var(--text-dark);text-decoration:none;transition:background var(--transition-fast);">
          <i class="bi bi-people"></i>  My Profile
        </a>
        <a href="<?php echo BASE_URL . '/modules/self_service/my_payslips.php'; ?>" style="display:block;padding:10px 16px;font-size:0.875rem;color:var(--text-dark);text-decoration:none;transition:background var(--transition-fast);">
          <i class="bi bi-wallet2"></i>  My Payslips
        </a>
        <a href="<?php echo BASE_URL . '/modules/self_service/my_leave.php'; ?>" style="display:block;padding:10px 16px;font-size:0.875rem;color:var(--text-dark);text-decoration:none;transition:background var(--transition-fast);">
          <i class="bi bi-calendar-date"></i>  My Leave
        </a>
        <div style="height:1px;background:var(--border);margin:4px 0;"></div>
        <a href="<?php echo BASE_URL . '/modules/auth/logout.php'; ?>" style="display:block;padding:10px 16px;font-size:0.875rem;color:var(--danger);text-decoration:none;transition:background var(--transition-fast);font-weight:500;">
          <i class="bi bi-power"></i>  Logout
        </a>
      </div>
    </div>
  </div>
</header>

<style>
  @media (max-width: 991px) {
    .mobile-toggle { display: flex !important; }
    .breadcrumb-trail { display: none !important; }
  }
  .user-dropdown-toggle:hover { background: var(--bg-light); }
  .user-dropdown a:hover { background: var(--bg-light); }
</style>
