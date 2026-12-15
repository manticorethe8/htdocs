<?php
/**
 * Employee Wizard — Employment Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Employment Information</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="department_id">Department <span class="required">*</span></label>
    <select name="department_id" id="department_id" class="form-select" required>
      <option value="">Select...</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?php echo $d['id']; ?>" <?php echo ($w['department_id'] ?? '') == $d['id'] ? 'selected' : ''; ?>><?php echo Helper::e($d['department_name']); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="job_title_id">Job Title <span class="required">*</span></label>
    <select name="job_title_id" id="job_title_id" class="form-select" required>
      <option value="">Select...</option>
      <?php foreach ($jobTitles as $jt): ?>
        <option value="<?php echo $jt['id']; ?>" <?php echo ($w['job_title_id'] ?? '') == $jt['id'] ? 'selected' : ''; ?>><?php echo Helper::e($jt['title_name']); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="job_grade_id">Job Grade</label>
    <select name="job_grade_id" id="job_grade_id" class="form-select">
      <option value="">Select...</option>
      <?php foreach ($jobGrades as $jg): ?>
        <option value="<?php echo $jg['id']; ?>" <?php echo ($w['job_grade_id'] ?? '') == $jg['id'] ? 'selected' : ''; ?>><?php echo Helper::e($jg['grade_name']); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="work_location_id">Work Location</label>
    <select name="work_location_id" id="work_location_id" class="form-select">
      <option value="">Select...</option>
      <?php foreach ($workLocations as $wl): ?>
        <option value="<?php echo $wl['id']; ?>" <?php echo ($w['work_location_id'] ?? '') == $wl['id'] ? 'selected' : ''; ?>><?php echo Helper::e($wl['location_name']); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="hire_date">Hire Date <span class="required">*</span></label>
    <input type="date" name="hire_date" id="hire_date" class="form-control" value="<?php echo Helper::e($w['hire_date'] ?? ''); ?>" required>
  </div>
  <div class="form-group">
    <label class="form-label" for="contract_type">Contract Type</label>
    <select name="contract_type" id="contract_type" class="form-select">
      <option value="permanent" <?php echo ($w['contract_type'] ?? 'permanent') === 'permanent' ? 'selected' : ''; ?>>Permanent</option>
      <option value="fixed_term" <?php echo ($w['contract_type'] ?? '') === 'fixed_term' ? 'selected' : ''; ?>>Fixed Term</option>
      <option value="casual" <?php echo ($w['contract_type'] ?? '') === 'casual' ? 'selected' : ''; ?>>Casual</option>
      <option value="intern" <?php echo ($w['contract_type'] ?? '') === 'intern' ? 'selected' : ''; ?>>Intern</option>
      <option value="consultant" <?php echo ($w['contract_type'] ?? '') === 'consultant' ? 'selected' : ''; ?>>Consultant</option>
    </select>
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="contract_end_date">Contract End Date</label>
    <input type="date" name="contract_end_date" id="contract_end_date" class="form-control" value="<?php echo Helper::e($w['contract_end_date'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="probation_end_date">Probation End Date</label>
    <input type="date" name="probation_end_date" id="probation_end_date" class="form-control" value="<?php echo Helper::e($w['probation_end_date'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="line_manager_id">Line Manager</label>
  <select name="line_manager_id" id="line_manager_id" class="form-select">
    <option value="">Select...</option>
  </select>
</div>
