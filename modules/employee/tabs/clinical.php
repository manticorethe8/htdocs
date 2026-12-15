<?php
/**
 * Employee Wizard — Clinical Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
$licenses = $w['licenses'] ?? [[]];
?>

<h4>Clinical Credentials</h4>
<p style="color:var(--text-muted);font-size:0.875rem;">Add licenses and certifications. You can add multiple.</p>

<div id="licenses-container">
  <?php foreach ($licenses as $i => $lic): ?>
  <div class="license-entry" style="padding:var(--gap-card);border:1px solid var(--border);border-radius:var(--card-radius);margin-bottom:var(--gap-card);">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">License Type</label>
        <input type="text" name="licenses[<?php echo $i; ?>][license_type]" class="form-control" placeholder="e.g., Medical License" value="<?php echo Helper::e($lic['license_type'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label class="form-label">License Number</label>
        <input type="text" name="licenses[<?php echo $i; ?>][license_number]" class="form-control" value="<?php echo Helper::e($lic['license_number'] ?? ''); ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Issuing Body</label>
        <input type="text" name="licenses[<?php echo $i; ?>][issuing_body]" class="form-control" value="<?php echo Helper::e($lic['issuing_body'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Issue Date</label>
        <input type="date" name="licenses[<?php echo $i; ?>][issue_date]" class="form-control" value="<?php echo Helper::e($lic['issue_date'] ?? ''); ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Expiry Date</label>
      <input type="date" name="licenses[<?php echo $i; ?>][expiry_date]" class="form-control" value="<?php echo Helper::e($lic['expiry_date'] ?? ''); ?>">
    </div>
  </div>
  <?php endforeach; ?>
</div>
