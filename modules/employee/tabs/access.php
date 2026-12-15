<?php
/**
 * Employee Wizard — Access Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>System Access</h4>
<div class="form-group">
  <label class="form-label" for="system_username">Username</label>
  <input type="text" name="system_username" id="system_username" class="form-control" placeholder="Auto-generated if left blank" value="<?php echo Helper::e($w['system_username'] ?? ''); ?>">
</div>
<div class="form-group">
  <label class="form-label" for="system_role_id">Role Assignment</label>
  <select name="system_role_id" id="system_role_id" class="form-select">
    <option value="">Select...</option>
    <?php foreach ($roles as $r): ?>
      <option value="<?php echo $r['id']; ?>" <?php echo ($w['system_role_id'] ?? '') == $r['id'] ? 'selected' : ''; ?>><?php echo Helper::e($r['role_name']); ?></option>
    <?php endforeach; ?>
  </select>
</div>
<label class="form-switch">
  <input type="checkbox" name="send_welcome_email" class="form-switch-input" value="1" <?php echo !isset($w['send_welcome_email']) || !empty($w['send_welcome_email']) ? 'checked' : ''; ?>>
  <span class="form-switch-label">Send welcome email with temporary password</span>
</label>
