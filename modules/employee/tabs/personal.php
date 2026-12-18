<?php
/**
 * Employee Wizard — Personal Tab
 * Washington Healthcare EMDM
 *
 * Module 1 — Personal Information:
 *   1.1 Identity · 1.2 Contact & Address · 1.3 Family & Authorized Dependents
 *   1.4 Emergency Contact · 1.5 Education & Qualifications
 *
 * Existing fields are kept as-is; only fields missing from the module
 * (per the Module 1 spec) are added here.
 */

$w = $wiz ?? [];

// Repeatable section data from the wizard session (blank rows filtered).
$deps  = Module1::cleanRows(is_array($w['dependents'] ?? null) ? $w['dependents'] : [], 'dependents');
$edus  = Module1::cleanRows(is_array($w['education'] ?? null) ? $w['education'] : [], 'education');
$langs = Module1::cleanRows(is_array($w['languages'] ?? null) ? $w['languages'] : [], 'languages');
$emgs  = Module1::cleanRows(is_array($w['emergency_contacts'] ?? null) ? $w['emergency_contacts'] : [], 'emergency_contacts');
$trns  = Module1::cleanRows(is_array($w['trainings'] ?? null) ? $w['trainings'] : [], 'trainings');

$photoExisting = !empty($w['photo_path']);
$isForeignNat  = Module1::isForeignNationality((string)($w['nationality'] ?? ''));
$isMarried     = ($w['marital_status'] ?? '') === 'married';
$yearNow       = (int)date('Y');
?>

<script src="<?php echo ASSETS_URL; ?>/js/module1.js"></script>
<input type="hidden" name="photo_existing" id="photo_existing" value="<?php echo $photoExisting ? '1' : '0'; ?>">

<h4>Personal Information</h4>
<p class="form-hint">Fields marked <span class="required">*</span> are required. Family, emergency contacts, education, languages and training accept multiple entries using the add buttons.</p>

<!-- ═══════════ 1.1 IDENTITY ═══════════ -->
<div class="m1-section">
  <div class="m1-section-title">Identity</div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="title">Title</label>
      <select name="title" id="title" class="form-select">
        <?php echo Module1::optionsHtml(Module1::titles(), (string)($w['title'] ?? ''), 'Select...'); ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
      <input type="text" name="first_name" id="first_name" class="form-control" maxlength="50" value="<?php echo Helper::e($w['first_name'] ?? ''); ?>" data-validate="required|alpha" required>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="father_name">Father's Name <span class="required">*</span></label>
      <input type="text" name="father_name" id="father_name" class="form-control" maxlength="50" value="<?php echo Helper::e($w['father_name'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="grandfather_name">Grandfather's Name <span class="required">*</span></label>
      <input type="text" name="grandfather_name" id="grandfather_name" class="form-control" maxlength="50" value="<?php echo Helper::e($w['grandfather_name'] ?? ''); ?>" required>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
      <input type="text" name="last_name" id="last_name" class="form-control" maxlength="50" value="<?php echo Helper::e($w['last_name'] ?? ''); ?>" data-validate="required|alpha" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="middle_name">Middle Name</label>
      <input type="text" name="middle_name" id="middle_name" class="form-control" maxlength="50" value="<?php echo Helper::e($w['middle_name'] ?? ''); ?>">
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="amharic_full_name">Full Name in Amharic (Local Script)</label>
    <input type="text" name="amharic_full_name" id="amharic_full_name" class="form-control" lang="am" maxlength="100" value="<?php echo Helper::e($w['amharic_full_name'] ?? ''); ?>">
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="gender">Gender <span class="required">*</span></label>
      <select name="gender" id="gender" class="form-select" required>
        <option value="">Select...</option>
        <?php echo Module1::optionsHtml(Module1::genders(), (string)($w['gender'] ?? ''), ''); ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="date_of_birth">Date of Birth <span class="required">*</span></label>
      <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="<?php echo Helper::e($w['date_of_birth'] ?? ''); ?>" required>
      <div class="form-hint">Employee must be at least 18 years old.</div>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="place_of_birth">Place of Birth (City/Town)</label>
      <input type="text" name="place_of_birth" id="place_of_birth" class="form-control" maxlength="100" value="<?php echo Helper::e($w['place_of_birth'] ?? ''); ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="marital_status">Marital Status <span class="required">*</span></label>
      <select name="marital_status" id="marital_status" class="form-select" required>
        <option value="">Select...</option>
        <?php echo Module1::optionsHtml(Module1::maritalStatuses(), (string)($w['marital_status'] ?? ''), ''); ?>
      </select>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="nationality">Nationality <span class="required">*</span></label>
      <select name="nationality" id="nationality" class="form-select" required>
        <option value="">Select...</option>
        <?php echo Module1::optionsHtml(Module1::groupAlphabetical(Module1::nationalities()), (string)($w['nationality'] ?? ''), ''); ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="national_id">National ID — Fayda / Kebele ID <span class="required">*</span></label>
      <input type="text" name="national_id" id="national_id" class="form-control" maxlength="50" pattern="[0-9]{6,16}" value="<?php echo Helper::e($w['national_id'] ?? ''); ?>" required>
      <div class="form-hint">Digits only — Fayda ID is 16 digits. Must be unique per employee.</div>
    </div>
  </div>

  <!-- Foreign nationals only (conditional) -->
  <div class="m1-foreign-block" style="display:<?php echo $isForeignNat ? '' : 'none'; ?>;">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="passport_number">Passport Number</label>
        <input type="text" name="passport_number" id="passport_number" class="form-control" maxlength="30" value="<?php echo Helper::e($w['passport_number'] ?? ''); ?>">
        <div class="form-hint">Required for foreign nationals.</div>
      </div>
      <div class="form-group">
        <label class="form-label" for="passport_expiry_date">Passport Expiry Date</label>
        <input type="date" name="passport_expiry_date" id="passport_expiry_date" class="form-control" value="<?php echo Helper::e($w['passport_expiry_date'] ?? ''); ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="work_permit_number">Work Permit / Residence Permit Number</label>
        <input type="text" name="work_permit_number" id="work_permit_number" class="form-control" maxlength="50" value="<?php echo Helper::e($w['work_permit_number'] ?? ''); ?>">
        <div class="form-hint">Required for foreign nationals.</div>
      </div>
      <div class="form-group">
        <label class="form-label" for="work_permit_expiry_date">Work Permit Expiry Date</label>
        <input type="date" name="work_permit_expiry_date" id="work_permit_expiry_date" class="form-control" value="<?php echo Helper::e($w['work_permit_expiry_date'] ?? ''); ?>">
      </div>
    </div>
  </div>

  <div class="form-group">
    <label class="form-label">Employee Photograph <span class="required">*</span></label>
    <div class="form-file">
      <input type="file" name="photo" id="photo" class="form-file-input" accept="image/jpeg,image/png">
      <div class="form-file-label">📁 Upload photo (JPG/PNG — used for the ID badge)</div>
    </div>
    <?php if ($photoExisting): ?>
      <img id="m1-photo-preview" class="m1-photo-img" src="<?php echo Helper::e(BASE_URL . '/' . $w['photo_path']); ?>" alt="Employee photo">
    <?php else: ?>
      <img id="m1-photo-preview" class="m1-photo-img" style="display:none;" alt="Employee photo">
    <?php endif; ?>
  </div>
</div>

<!-- ═══════════ 1.2 CONTACT & ADDRESS ═══════════ -->
<div class="m1-section">
  <div class="m1-section-title">Contact &amp; Address</div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="phone">Mobile Phone Number <span class="required">*</span></label>
      <input type="tel" name="phone" id="phone" class="form-control" maxlength="20" value="<?php echo Helper::e($w['phone'] ?? ''); ?>" required>
      <div class="form-hint">e.g. 09XXXXXXXX or +2519XXXXXXXX.</div>
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Personal Email Address</label>
      <input type="email" name="email" id="email" class="form-control" maxlength="100" value="<?php echo Helper::e($w['email'] ?? ''); ?>" data-validate="required|email" required>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="work_email">Work Email Address</label>
      <input type="email" name="work_email" id="work_email" class="form-control" maxlength="100" value="<?php echo Helper::e($w['work_email'] ?? ''); ?>">
      <div class="form-hint">Required for office-based employees.</div>
    </div>
    <div class="form-group">
      <label class="form-label" for="house_number">House Number <span class="required">*</span></label>
      <input type="text" name="house_number" id="house_number" class="form-control" maxlength="30" value="<?php echo Helper::e($w['house_number'] ?? ''); ?>" required>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="residential_region">Residential Region <span class="required">*</span></label>
      <select name="residential_region" id="residential_region" class="form-select" required>
        <option value="">Select...</option>
        <?php echo Module1::optionsHtml(Module1::regions(), (string)($w['residential_region'] ?? ''), ''); ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="zone_subcity">Zone / Sub-city <span class="required">*</span></label>
      <input type="text" name="zone_subcity" id="zone_subcity" class="form-control" list="m1-zone-list" maxlength="100" value="<?php echo Helper::e($w['zone_subcity'] ?? ''); ?>" required>
      <div class="form-hint">Suggestions depend on the selected region.</div>
      <datalist id="m1-zone-list"></datalist>
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="woreda">Woreda <span class="required">*</span></label>
    <input type="text" name="woreda" id="woreda" class="form-control" maxlength="100" value="<?php echo Helper::e($w['woreda'] ?? ''); ?>" required>
    <div class="form-hint">Depends on the selected zone.</div>
  </div>

  <div class="form-group">
    <label class="form-label" for="address">Permanent Address</label>
    <textarea name="address" id="address" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($w['address'] ?? ''); ?></textarea>
    <div class="form-hint">Optional — permanent/home address, kept separate from the residential address above.</div>
  </div>
</div>

<!-- ═══════════ 1.3 FAMILY & AUTHORIZED DEPENDENTS ═══════════ -->
<div class="m1-section">
  <div class="m1-section-title">Family &amp; Dependents</div>
  <p class="form-hint">Sensitive family information — access is restricted to authorized HR personnel.</p>

  <!-- Spouse (required when marital status = Married) -->
  <div class="m1-spouse-block" style="display:<?php echo $isMarried ? '' : 'none'; ?>;">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="spouse_full_name">Spouse Full Name</label>
        <input type="text" name="spouse_full_name" id="spouse_full_name" class="form-control" maxlength="100" value="<?php echo Helper::e($w['spouse_full_name'] ?? ''); ?>">
        <div class="form-hint">Required when Marital Status is Married.</div>
      </div>
      <div class="form-group">
        <label class="form-label" for="spouse_date_of_birth">Spouse Date of Birth</label>
        <input type="date" name="spouse_date_of_birth" id="spouse_date_of_birth" class="form-control" value="<?php echo Helper::e($w['spouse_date_of_birth'] ?? ''); ?>">
      </div>
    </div>
  </div>

  <!-- Dependents (repeatable) -->
  <label class="form-label">Dependents</label>
  <div class="m1-repeat-wrap">
    <div id="m1-dependents" data-m1-rows data-m1-label="Dependent">
      <?php $i = 0; foreach ($deps as $dep): ?>
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Dependent #<?php echo $i + 1; ?></span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Full Name <span class="required">*</span></label>
              <input type="text" name="dependents[<?php echo $i; ?>][full_name]" class="form-control" maxlength="100" value="<?php echo Helper::e($dep['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Date of Birth <span class="required">*</span></label>
              <input type="date" name="dependents[<?php echo $i; ?>][date_of_birth]" class="form-control" value="<?php echo Helper::e($dep['date_of_birth'] ?? ''); ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Relationship to Employee</label>
              <select name="dependents[<?php echo $i; ?>][relationship]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::dependentRelationships(), (string)($dep['relationship'] ?? ''), 'Select...'); ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Eligible for Employee Benefits <span class="required">*</span></label>
              <select name="dependents[<?php echo $i; ?>][eligible_for_benefits]" class="form-select" data-m1-eligible>
                <option value="no" <?php echo ($dep['eligible_for_benefits'] ?? 'no') === 'no' ? 'selected' : ''; ?>>No</option>
                <option value="yes" <?php echo ($dep['eligible_for_benefits'] ?? '') === 'yes' ? 'selected' : ''; ?>>Yes</option>
              </select>
            </div>
          </div>
          <div class="m1-benefits <?php echo ($dep['eligible_for_benefits'] ?? 'no') === 'yes' ? '' : 'is-off'; ?>">
            <span class="form-label">Benefit Eligibility Type</span>
            <?php
            $depBenefits = [];
            if (is_array($dep['benefits'] ?? null)) {
                $depBenefits = $dep['benefits'];
            } elseif (is_string($dep['benefit_eligibility_types'] ?? null) && $dep['benefit_eligibility_types'] !== '') {
                $depBenefits = array_map('trim', explode(',', $dep['benefit_eligibility_types']));
            }
            foreach (Module1::benefitTypes() as $bt):
            ?>
              <label class="m1-check"><input type="checkbox" name="dependents[<?php echo $i; ?>][benefits][]" value="<?php echo Helper::e($bt); ?>" <?php echo in_array($bt, $depBenefits, true) ? 'checked' : ''; ?>> <?php echo Helper::e($bt); ?></label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php $i++; endforeach; ?>
    </div>
    <div class="m1-empty-note form-hint" style="display:<?php echo count($deps) ? 'none' : 'block'; ?>;">No dependents added yet.</div>
    <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-dependents" data-m1-tpl="tpl-dependents">+ Add Dependent</button>
  </div>

  <template id="tpl-dependents">
    <div class="m1-repeat-row">
      <div class="m1-repeat-head">
        <span class="m1-row-title">Dependent</span>
        <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name <span class="required">*</span></label>
          <input type="text" name="dependents[__IDX__][full_name]" class="form-control" maxlength="100" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth <span class="required">*</span></label>
          <input type="date" name="dependents[__IDX__][date_of_birth]" class="form-control" value="">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Relationship to Employee</label>
          <select name="dependents[__IDX__][relationship]" class="form-select">
            <?php echo Module1::optionsHtml(Module1::dependentRelationships(), null, 'Select...'); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Eligible for Employee Benefits <span class="required">*</span></label>
          <select name="dependents[__IDX__][eligible_for_benefits]" class="form-select" data-m1-eligible>
            <option value="no" selected>No</option>
            <option value="yes">Yes</option>
          </select>
        </div>
      </div>
      <div class="m1-benefits is-off">
        <span class="form-label">Benefit Eligibility Type</span>
        <?php foreach (Module1::benefitTypes() as $bt): ?>
          <label class="m1-check"><input type="checkbox" name="dependents[__IDX__][benefits][]" value="<?php echo Helper::e($bt); ?>"> <?php echo Helper::e($bt); ?></label>
        <?php endforeach; ?>
      </div>
    </div>
  </template>
</div>

<!-- ═══════════ 1.4 EMERGENCY CONTACT ═══════════ -->
<div class="m1-section">
  <div class="m1-section-title">Emergency Contact</div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="emergency_contact_name">Emergency Contact Name <span class="required">*</span></label>
      <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control" maxlength="100" value="<?php echo Helper::e($w['emergency_contact_name'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="emergency_contact_relationship">Relationship to Employee <span class="required">*</span></label>
      <select name="emergency_contact_relationship" id="emergency_contact_relationship" class="form-select" required>
        <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), (string)($w['emergency_contact_relationship'] ?? ''), 'Select...'); ?>
      </select>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="emergency_contact_phone">Primary Phone Number <span class="required">*</span></label>
      <input type="tel" name="emergency_contact_phone" id="emergency_contact_phone" class="form-control" maxlength="20" value="<?php echo Helper::e($w['emergency_contact_phone'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="emergency_contact_alternate_phone">Alternate Phone Number</label>
      <input type="tel" name="emergency_contact_alternate_phone" id="emergency_contact_alternate_phone" class="form-control" maxlength="20" value="<?php echo Helper::e($w['emergency_contact_alternate_phone'] ?? ''); ?>">
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="emergency_contact_address">Contact Address</label>
    <textarea name="emergency_contact_address" id="emergency_contact_address" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($w['emergency_contact_address'] ?? ''); ?></textarea>
  </div>

  <!-- Additional emergency contacts (repeatable) -->
  <label class="form-label">Additional Emergency Contacts</label>
  <div class="m1-repeat-wrap">
    <div id="m1-emergency-extra" data-m1-rows data-m1-label="Emergency Contact">
      <?php $i = 0; foreach ($emgs as $emg): ?>
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Emergency Contact #<?php echo $i + 1; ?></span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Contact Name <span class="required">*</span></label>
              <input type="text" name="emergency_contacts[<?php echo $i; ?>][contact_name]" class="form-control" maxlength="100" value="<?php echo Helper::e($emg['contact_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Relationship <span class="required">*</span></label>
              <select name="emergency_contacts[<?php echo $i; ?>][relationship]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), (string)($emg['relationship'] ?? ''), 'Select...'); ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Primary Phone Number <span class="required">*</span></label>
              <input type="tel" name="emergency_contacts[<?php echo $i; ?>][phone_number]" class="form-control" maxlength="20" value="<?php echo Helper::e($emg['phone_number'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Alternate Phone Number</label>
              <input type="tel" name="emergency_contacts[<?php echo $i; ?>][alternate_phone]" class="form-control" maxlength="20" value="<?php echo Helper::e($emg['alternate_phone'] ?? ''); ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Contact Address</label>
            <textarea name="emergency_contacts[<?php echo $i; ?>][contact_address]" class="form-control" rows="2" maxlength="1000"><?php echo Helper::e($emg['contact_address'] ?? ''); ?></textarea>
          </div>
        </div>
      <?php $i++; endforeach; ?>
    </div>
    <div class="m1-empty-note form-hint" style="display:<?php echo count($emgs) ? 'none' : 'block'; ?>;">No additional emergency contacts.</div>
    <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-emergency-extra" data-m1-tpl="tpl-emergency">+ Add Emergency Contact</button>
  </div>

  <template id="tpl-emergency">
    <div class="m1-repeat-row">
      <div class="m1-repeat-head">
        <span class="m1-row-title">Emergency Contact</span>
        <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Contact Name <span class="required">*</span></label>
          <input type="text" name="emergency_contacts[__IDX__][contact_name]" class="form-control" maxlength="100" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Relationship <span class="required">*</span></label>
          <select name="emergency_contacts[__IDX__][relationship]" class="form-select">
            <?php echo Module1::optionsHtml(Module1::emergencyRelationships(), null, 'Select...'); ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Primary Phone Number <span class="required">*</span></label>
          <input type="tel" name="emergency_contacts[__IDX__][phone_number]" class="form-control" maxlength="20" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Alternate Phone Number</label>
          <input type="tel" name="emergency_contacts[__IDX__][alternate_phone]" class="form-control" maxlength="20" value="">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Contact Address</label>
        <textarea name="emergency_contacts[__IDX__][contact_address]" class="form-control" rows="2" maxlength="1000"></textarea>
      </div>
    </div>
  </template>
</div>

<!-- ═══════════ 1.5 EDUCATION & QUALIFICATIONS ═══════════ -->
<div class="m1-section">
  <div class="m1-section-title">Education &amp; Qualifications</div>

  <div class="form-group">
    <label class="form-label" for="highest_qualification_level">Highest Qualification Level <span class="required">*</span></label>
    <select name="highest_qualification_level" id="highest_qualification_level" class="form-select" required>
      <?php echo Module1::optionsHtml(Module1::qualificationLevels(), (string)($w['highest_qualification_level'] ?? ''), 'Select...'); ?>
    </select>
  </div>

  <!-- Qualifications (repeatable) -->
  <label class="form-label">Qualifications</label>
  <div class="m1-repeat-wrap">
    <div id="m1-education" data-m1-rows data-m1-label="Qualification">
      <?php $i = 0; foreach ($edus as $edu): ?>
        <?php $equivHidden = Module1::isEthiopia((string)($edu['country_of_study'] ?? '')); ?>
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Qualification #<?php echo $i + 1; ?></span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Qualification Level <span class="required">*</span></label>
              <select name="education[<?php echo $i; ?>][qualification_level]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::qualificationLevels(), (string)($edu['qualification_level'] ?? ''), 'Select...'); ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Institution Name <span class="required">*</span></label>
              <input type="text" name="education[<?php echo $i; ?>][institution_name]" class="form-control" maxlength="150" value="<?php echo Helper::e($edu['institution_name'] ?? ''); ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Field of Study <span class="required">*</span></label>
              <input type="text" name="education[<?php echo $i; ?>][field_of_study]" class="form-control" maxlength="150" value="<?php echo Helper::e($edu['field_of_study'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Year of Graduation <span class="required">*</span></label>
              <input type="number" name="education[<?php echo $i; ?>][year_of_graduation]" class="form-control" min="1900" max="<?php echo $yearNow; ?>" value="<?php echo Helper::e($edu['year_of_graduation'] ?? ''); ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Country of Study <span class="required">*</span></label>
              <select name="education[<?php echo $i; ?>][country_of_study]" class="form-select" data-m1-country>
                <?php echo Module1::optionsHtml(Module1::countries(), (string)($edu['country_of_study'] ?? ''), 'Select...'); ?>
              </select>
            </div>
          </div>
          <!-- Equivalency / COC (conditional on foreign qualifications) -->
          <div class="m1-equiv-block" style="display:<?php echo $equivHidden ? 'none' : ''; ?>;">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Equivalency / COC Status</label>
                <select name="education[<?php echo $i; ?>][equivalency_status]" class="form-select" data-m1-equiv-status>
                  <?php echo Module1::optionsHtml(Module1::equivalencyStatuses(), (string)($edu['equivalency_status'] ?? ''), 'Select...'); ?>
                </select>
                <div class="form-hint">Required for foreign qualifications.</div>
              </div>
              <div class="form-group">
                <label class="form-label">Equivalency / COC Reference Number</label>
                <input type="text" name="education[<?php echo $i; ?>][equivalency_reference_number]" class="form-control" maxlength="50" value="<?php echo Helper::e($edu['equivalency_reference_number'] ?? ''); ?>">
                <div class="form-hint">Required when COC is applied for or granted.</div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Equivalency / COC Document</label>
              <input type="hidden" name="education[<?php echo $i; ?>][equivalency_document_path]" value="<?php echo Helper::e($edu['equivalency_document_path'] ?? ''); ?>">
              <div class="form-file">
                <input type="file" name="equivalency_doc[]" class="form-file-input" accept=".pdf,image/jpeg,image/png">
                <div class="form-file-label"><?php echo !empty($edu['equivalency_document_path']) ? '✓ Document uploaded — choose a file to replace' : '📁 Upload COC/equivalency document (PDF/JPG/PNG)'; ?></div>
              </div>
            </div>
          </div>
        </div>
      <?php $i++; endforeach; ?>
    </div>
    <div class="m1-empty-note form-hint" style="display:<?php echo count($edus) ? 'none' : 'block'; ?>;">No qualifications added yet.</div>
    <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-education" data-m1-tpl="tpl-education">+ Add Qualification</button>
  </div>

  <template id="tpl-education">
    <div class="m1-repeat-row">
      <div class="m1-repeat-head">
        <span class="m1-row-title">Qualification</span>
        <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Qualification Level <span class="required">*</span></label>
          <select name="education[__IDX__][qualification_level]" class="form-select">
            <?php echo Module1::optionsHtml(Module1::qualificationLevels(), null, 'Select...'); ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Institution Name <span class="required">*</span></label>
          <input type="text" name="education[__IDX__][institution_name]" class="form-control" maxlength="150" value="">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Field of Study <span class="required">*</span></label>
          <input type="text" name="education[__IDX__][field_of_study]" class="form-control" maxlength="150" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Year of Graduation <span class="required">*</span></label>
          <input type="number" name="education[__IDX__][year_of_graduation]" class="form-control" min="1900" max="<?php echo $yearNow; ?>" value="">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Country of Study <span class="required">*</span></label>
          <select name="education[__IDX__][country_of_study]" class="form-select" data-m1-country>
            <?php echo Module1::optionsHtml(Module1::countries(), null, 'Select...'); ?>
          </select>
        </div>
      </div>
      <div class="m1-equiv-block" style="display:none;">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Equivalency / COC Status</label>
            <select name="education[__IDX__][equivalency_status]" class="form-select" data-m1-equiv-status>
              <?php echo Module1::optionsHtml(Module1::equivalencyStatuses(), null, 'Select...'); ?>
            </select>
            <div class="form-hint">Required for foreign qualifications.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Equivalency / COC Reference Number</label>
            <input type="text" name="education[__IDX__][equivalency_reference_number]" class="form-control" maxlength="50" value="">
            <div class="form-hint">Required when COC is applied for or granted.</div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Equivalency / COC Document</label>
          <input type="hidden" name="education[__IDX__][equivalency_document_path]" value="">
          <div class="form-file">
            <input type="file" name="equivalency_doc[]" class="form-file-input" accept=".pdf,image/jpeg,image/png">
            <div class="form-file-label">📁 Upload COC/equivalency document (PDF/JPG/PNG)</div>
          </div>
        </div>
      </div>
    </div>
  </template>

  <!-- Languages (repeatable) -->
  <label class="form-label" style="margin-top:var(--gap-card);display:block;">Languages</label>
  <div class="m1-repeat-wrap">
    <div id="m1-languages" data-m1-rows data-m1-label="Language">
      <?php $i = 0; foreach ($langs as $lang): ?>
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Language #<?php echo $i + 1; ?></span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Language <span class="required">*</span></label>
              <input type="text" name="languages[<?php echo $i; ?>][language]" class="form-control" maxlength="50" list="m1-language-list" value="<?php echo Helper::e($lang['language'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Proficiency Level <span class="required">*</span></label>
              <select name="languages[<?php echo $i; ?>][proficiency_level]" class="form-select">
                <?php echo Module1::optionsHtml(Module1::proficiencyLevels(), (string)($lang['proficiency_level'] ?? ''), 'Select...'); ?>
              </select>
            </div>
          </div>
        </div>
      <?php $i++; endforeach; ?>
    </div>
    <div class="m1-empty-note form-hint" style="display:<?php echo count($langs) ? 'none' : 'block'; ?>;">No languages added yet.</div>
    <datalist id="m1-language-list">
      <option value="Amharic"><option value="Afaan Oromo"><option value="Tigrinya"><option value="Somali"><option value="Arabic"><option value="English"><option value="French"><option value="Spanish"><option value="German">
    </datalist>
    <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-languages" data-m1-tpl="tpl-languages">+ Add Language</button>
  </div>

  <template id="tpl-languages">
    <div class="m1-repeat-row">
      <div class="m1-repeat-head">
        <span class="m1-row-title">Language</span>
        <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Language <span class="required">*</span></label>
          <input type="text" name="languages[__IDX__][language]" class="form-control" maxlength="50" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Proficiency Level <span class="required">*</span></label>
          <select name="languages[__IDX__][proficiency_level]" class="form-select">
            <?php echo Module1::optionsHtml(Module1::proficiencyLevels(), null, 'Select...'); ?>
          </select>
        </div>
      </div>
    </div>
  </template>

  <!-- Training & Certifications (repeatable) — professional licenses belong in Clinical -->
  <label class="form-label" style="margin-top:var(--gap-card);display:block;">Training &amp; Certifications</label>
  <p class="form-hint">e.g. BLS, ACLS, IPC. Professional licenses belong in the Clinical section.</p>
  <div class="m1-repeat-wrap">
    <div id="m1-trainings" data-m1-rows data-m1-label="Training / Certification">
      <?php $i = 0; foreach ($trns as $trn): ?>
        <div class="m1-repeat-row">
          <div class="m1-repeat-head">
            <span class="m1-row-title">Training / Certification #<?php echo $i + 1; ?></span>
            <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Program Name <span class="required">*</span></label>
              <input type="text" name="trainings[<?php echo $i; ?>][program_name]" class="form-control" maxlength="100" placeholder="e.g. BLS, ACLS, IPC" value="<?php echo Helper::e($trn['program_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select name="trainings[<?php echo $i; ?>][program_category]" class="form-select">
                <option value="">Select...</option>
                <?php echo Module1::optionsHtml(Module1::trainingCategories(), (string)($trn['program_category'] ?? ''), ''); ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Provider</label>
              <input type="text" name="trainings[<?php echo $i; ?>][provider]" class="form-control" maxlength="100" value="<?php echo Helper::e($trn['provider'] ?? ''); ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Date Completed</label>
              <input type="date" name="trainings[<?php echo $i; ?>][date]" class="form-control" value="<?php echo Helper::e($trn['date'] ?? ''); ?>">
            </div>
          </div>
        </div>
      <?php $i++; endforeach; ?>
    </div>
    <div class="m1-empty-note form-hint" style="display:<?php echo count($trns) ? 'none' : 'block'; ?>;">No training/certifications added yet.</div>
    <button type="button" class="btn btn-sm btn-outline-primary m1-add-btn" data-m1-add="m1-trainings" data-m1-tpl="tpl-training">+ Add Training / Certification</button>
  </div>

  <template id="tpl-training">
    <div class="m1-repeat-row">
      <div class="m1-repeat-head">
        <span class="m1-row-title">Training / Certification</span>
        <button type="button" class="btn btn-sm btn-outline-danger m1-remove">✕ Remove</button>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Program Name <span class="required">*</span></label>
          <input type="text" name="trainings[__IDX__][program_name]" class="form-control" maxlength="100" placeholder="e.g. BLS, ACLS, IPC" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="trainings[__IDX__][program_category]" class="form-select">
            <option value="">Select...</option>
            <?php echo Module1::optionsHtml(Module1::trainingCategories(), null, ''); ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Provider</label>
          <input type="text" name="trainings[__IDX__][provider]" class="form-control" maxlength="100" value="">
        </div>
        <div class="form-group">
          <label class="form-label">Date Completed</label>
          <input type="date" name="trainings[__IDX__][date]" class="form-control" value="">
        </div>
      </div>
    </div>
  </template>
</div>
