<?php
/**
 * Employee Wizard — Payroll Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Payroll Information</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="basic_salary">Basic Salary</label>
    <input type="number" name="basic_salary" id="basic_salary" class="form-control" step="0.01" min="0" value="<?php echo Helper::e($w['basic_salary'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="currency">Currency</label>
    <select name="currency" id="currency" class="form-select">
      <option value="ETB" <?php echo ($w['currency'] ?? 'ETB') === 'ETB' ? 'selected' : ''; ?>>ETB</option>
      <option value="USD" <?php echo ($w['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD</option>
    </select>
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="bank_name">Bank Name</label>
    <input type="text" name="bank_name" id="bank_name" class="form-control" value="<?php echo Helper::e($w['bank_name'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="bank_account_number">Account Number</label>
    <input type="text" name="bank_account_number" id="bank_account_number" class="form-control" value="<?php echo Helper::e($w['bank_account_number'] ?? ''); ?>">
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="pension_number">Pension Number</label>
    <input type="text" name="pension_number" id="pension_number" class="form-control" value="<?php echo Helper::e($w['pension_number'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="tax_identification_number">TIN</label>
    <input type="text" name="tax_identification_number" id="tax_identification_number" class="form-control" value="<?php echo Helper::e($w['tax_identification_number'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-switch">
    <input type="checkbox" name="is_overtime_eligible" class="form-switch-input" value="1" <?php echo !empty($w['is_overtime_eligible']) ? 'checked' : ''; ?>>
    <span class="form-switch-label">Overtime Eligible</span>
  </label>
</div>
