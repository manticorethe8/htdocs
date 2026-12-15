<?php
/**
 * Employee Wizard — Compliance Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Compliance & Health</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="vaccination_name">Vaccination Name</label>
    <input type="text" name="vaccination_name" id="vaccination_name" class="form-control" value="<?php echo Helper::e($w['vaccination_name'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="vaccination_date">Vaccination Date</label>
    <input type="date" name="vaccination_date" id="vaccination_date" class="form-control" value="<?php echo Helper::e($w['vaccination_date'] ?? ''); ?>">
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="tb_screening_date">TB Screening Date</label>
    <input type="date" name="tb_screening_date" id="tb_screening_date" class="form-control" value="<?php echo Helper::e($w['tb_screening_date'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="medical_fitness_expiry_date">Medical Fitness Expiry</label>
    <input type="date" name="medical_fitness_expiry_date" id="medical_fitness_expiry_date" class="form-control" value="<?php echo Helper::e($w['medical_fitness_expiry_date'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="background_check_status">Background Check Status</label>
  <select name="background_check_status" id="background_check_status" class="form-select">
    <option value="pending" <?php echo ($w['background_check_status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option>
    <option value="cleared" <?php echo ($w['background_check_status'] ?? '') === 'cleared' ? 'selected' : ''; ?>>Cleared</option>
    <option value="flagged" <?php echo ($w['background_check_status'] ?? '') === 'flagged' ? 'selected' : ''; ?>>Flagged</option>
    <option value="expired" <?php echo ($w['background_check_status'] ?? '') === 'expired' ? 'selected' : ''; ?>>Expired</option>
  </select>
</div>
