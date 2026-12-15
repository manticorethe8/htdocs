<?php
/**
 * Employee Wizard — Personal Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Personal Information</h4>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
    <input type="text" name="first_name" id="first_name" class="form-control" value="<?php echo Helper::e($w['first_name'] ?? ''); ?>" data-validate="required|alpha" required>
  </div>
  <div class="form-group">
    <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
    <input type="text" name="last_name" id="last_name" class="form-control" value="<?php echo Helper::e($w['last_name'] ?? ''); ?>" data-validate="required|alpha" required>
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="middle_name">Middle Name</label>
    <input type="text" name="middle_name" id="middle_name" class="form-control" value="<?php echo Helper::e($w['middle_name'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="date_of_birth">Date of Birth</label>
    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="<?php echo Helper::e($w['date_of_birth'] ?? ''); ?>">
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="gender">Gender</label>
    <select name="gender" id="gender" class="form-select">
      <option value="">Select...</option>
      <option value="male" <?php echo ($w['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
      <option value="female" <?php echo ($w['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
    
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="nationality">Nationality</label>
    <input type="text" name="nationality" id="nationality" class="form-control" value="<?php echo Helper::e($w['nationality'] ?? ''); ?>">
  </div>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="marital_status">Marital Status</label>
    <select name="marital_status" id="marital_status" class="form-select">
      <option value="">Select...</option>
      <option value="single" <?php echo ($w['marital_status'] ?? '') === 'single' ? 'selected' : ''; ?>>Single</option>
      <option value="married" <?php echo ($w['marital_status'] ?? '') === 'married' ? 'selected' : ''; ?>>Married</option>
      <option value="divorced" <?php echo ($w['marital_status'] ?? '') === 'divorced' ? 'selected' : ''; ?>>Divorced</option>
      <option value="widowed" <?php echo ($w['marital_status'] ?? '') === 'widowed' ? 'selected' : ''; ?>>Widowed</option>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="phone">Phone</label>
    <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo Helper::e($w['phone'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="email">Email <span class="required">*</span></label>
  <input type="email" name="email" id="email" class="form-control" value="<?php echo Helper::e($w['email'] ?? ''); ?>" data-validate="required|email" required>
</div>
<div class="form-group">
  <label class="form-label" for="address">Address</label>
  <textarea name="address" id="address" class="form-control" rows="2"><?php echo Helper::e($w['address'] ?? ''); ?></textarea>
</div>
<div class="form-row">
  <div class="form-group">
    <label class="form-label" for="emergency_contact_name">Emergency Contact Name</label>
    <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control" value="<?php echo Helper::e($w['emergency_contact_name'] ?? ''); ?>">
  </div>
  <div class="form-group">
    <label class="form-label" for="emergency_contact_phone">Emergency Contact Phone</label>
    <input type="tel" name="emergency_contact_phone" id="emergency_contact_phone" class="form-control" value="<?php echo Helper::e($w['emergency_contact_phone'] ?? ''); ?>">
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="photo">Photo</label>
  <div class="form-file">
    <input type="file" name="photo" id="photo" class="form-file-input" accept="image/*">
    <div class="form-file-label"><?php echo !empty($w['photo_path']) ? '✓ Photo uploaded' : '📁 Upload employee photo'; ?></div>
  </div>
</div>
