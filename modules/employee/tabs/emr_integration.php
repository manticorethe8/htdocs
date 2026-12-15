<?php
/**
 * Employee Wizard — EMR Integration Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>EMR Integration</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="emr_provider_id">EMR Provider ID</label>
    <input type="text" name="emr_provider_id" id="emr_provider_id" class="form-control" value="<?php echo Helper::e($w['emr_provider_id'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="emr_username">EMR Username</label>
    <input type="text" name="emr_username" id="emr_username" class="form-control" value="<?php echo Helper::e($w['emr_username'] ?? ''); ?>">
  </div>
</div>
<div style="display:flex;flex-direction:column;gap:var(--gap-element);margin-top:var(--gap-element);">
  <label class="form-switch">
    <input type="checkbox" name="emr_access_enabled" class="form-switch-input" value="1" <?php echo !empty($w['emr_access_enabled']) ? 'checked' : ''; ?>>
    <span class="form-switch-label">EMR System Access Enabled</span>
  </label>
  <label class="form-switch">
    <input type="checkbox" name="emr_ordering_privileges" class="form-switch-input" value="1" <?php echo !empty($w['emr_ordering_privileges']) ? 'checked' : ''; ?>>
    <span class="form-switch-label">Ordering Privileges</span>
  </label>
</div>
