<?php
/**
 * Permission Matrix
 * Washington Healthcare EMDM
 * Visual roles x permissions toggle grid with instant save via fetch API.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../core/Auth.php';

Auth::requireMasterAdmin();

try {
    $roles = Database::fetchAll("SELECT id, role_code, role_name FROM roles WHERE is_active = 1 ORDER BY role_name");
    $permissions = Database::fetchAll("SELECT id, permission_code, permission_name, module_name FROM permissions WHERE is_active = 1 ORDER BY module_name, permission_code");

    $rolePermissions = [];
    $rpRows = Database::fetchAll("SELECT role_id, permission_id FROM role_permissions");
    foreach ($rpRows as $rp) {
        $rolePermissions[$rp['role_id']][$rp['permission_id']] = true;
    }
} catch (PDOException $e) {
    $roles = $permissions = [];
    $rolePermissions = [];
}

$pageTitle = 'Permission Matrix';
$pageDescription = 'Visual grid to manage role permissions.';

ob_start();
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">Permission Matrix</h3>
    <span style="font-size:0.875rem;color:var(--text-muted);">Toggle permissions instantly — changes save automatically.</span>
  </div>
  <div class="card-body" style="overflow-x:auto;">
    <table class="data-table" style="min-width:800px;">
      <thead>
        <tr>
          <th style="position:sticky;left:0;background:var(--white);z-index:10;">Permission</th>
          <?php foreach ($roles as $role): ?>
            <th style="text-align:center;min-width:80px;"><?php echo Helper::e($role['role_name']); ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php
        $currentModule = '';
        foreach ($permissions as $perm):
          if ($perm['module_name'] !== $currentModule):
            $currentModule = $perm['module_name'];
        ?>
          <tr>
            <td colspan="<?php echo count($roles) + 1; ?>" style="background:var(--bg-light);font-weight:600;font-size:0.8125rem;text-transform:uppercase;color:var(--text-muted);padding:8px 16px;">
              <?php echo Helper::e($currentModule); ?>
            </td>
          </tr>
        <?php endif; ?>
          <tr>
            <td style="position:sticky;left:0;background:var(--white);z-index:10;">
              <div style="font-weight:500;"><?php echo Helper::e($perm['permission_name']); ?></div>
              <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo Helper::e($perm['permission_code']); ?></div>
            </td>
            <?php foreach ($roles as $role): ?>
              <td style="text-align:center;">
                <input type="checkbox"
                       class="perm-toggle"
                       data-role-id="<?php echo $role['id']; ?>"
                       data-perm-id="<?php echo $perm['id']; ?>"
                       <?php echo isset($rolePermissions[$role['id']][$perm['id']]) ? 'checked' : ''; ?>
                       style="width:18px;height:18px;cursor:pointer;">
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  PermissionMatrix.init('.data-table');
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../../layouts/main.php';
