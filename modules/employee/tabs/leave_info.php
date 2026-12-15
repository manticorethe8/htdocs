<?php
/**
 * Employee Wizard — Leave Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Leave Information</h4>
<div class="form-group">
  <label class="form-label" for="leave_policy_group_id">Leave Policy Group</label>
  <select name="leave_policy_group_id" id="leave_policy_group_id" class="form-select">
    <option value="">Select...</option>
    <?php foreach ($leavePolicyGroups as $lpg): ?>
      <option value="<?php echo $lpg['id']; ?>" <?php echo ($w['leave_policy_group_id'] ?? '') == $lpg['id'] ? 'selected' : ''; ?>><?php echo Helper::e($lpg['group_name']); ?></option>
    <?php endforeach; ?>
  </select>
</div>
<p style="color:var(--text-muted);font-size:0.875rem;">Leave balances will be auto-calculated based on the selected policy group.</p>
