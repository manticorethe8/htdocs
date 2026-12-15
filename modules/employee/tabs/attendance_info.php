<?php
/**
 * Employee Wizard — Attendance Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Attendance Information</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="shift_id">Default Shift</label>
    <select name="shift_id" id="shift_id" class="form-select">
      <option value="">Select...</option>
      <?php foreach ($shiftGroups as $sg): ?>
        <option value="<?php echo $sg['id']; ?>" <?php echo ($w['shift_id'] ?? '') == $sg['id'] ? 'selected' : ''; ?>><?php echo Helper::e($sg['shift_name']); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="biometric_device_id">Biometric Device ID</label>
    <input type="text" name="biometric_device_id" id="biometric_device_id" class="form-control" value="<?php echo Helper::e($w['biometric_device_id'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="work_schedule_type">Work Schedule Type</label>
  <select name="work_schedule_type" id="work_schedule_type" class="form-select">
    <option value="standard" <?php echo ($w['work_schedule_type'] ?? 'standard') === 'standard' ? 'selected' : ''; ?>>Standard</option>
    <option value="shift" <?php echo ($w['work_schedule_type'] ?? '') === 'shift' ? 'selected' : ''; ?>>Shift</option>
    <option value="flexible" <?php echo ($w['work_schedule_type'] ?? '') === 'flexible' ? 'selected' : ''; ?>>Flexible</option>
    <option value="remote" <?php echo ($w['work_schedule_type'] ?? '') === 'remote' ? 'selected' : ''; ?>>Remote</option>
  </select>
</div>
