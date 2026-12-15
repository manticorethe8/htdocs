/**
 * Module 1 — Personal Information UI
 * Washington Healthcare EMDM
 *
 * Repeatable section rows (add/edit/remove), conditional field toggles
 * (spouse when married, passport/permit for foreign nationals, zone
 * cascade from region, benefit eligibility, equivalency for foreign
 * qualifications) and the client-side mirror of the step-1 validation.
 * Server-side validation in core/Module1.php remains authoritative.
 */

const M1_ZONES = {
  'Addis Ababa': ['Akaki Kality', 'Arada', 'Bole', 'Gullele', 'Kirkos', 'Kolfe Keranio', 'Lideta', 'Nefas Silk-Lafto', 'Yeka'],
  'Dire Dawa': ['Dire Dawa'],
  'Afar': ['Zone 1', 'Zone 2', 'Zone 3', 'Zone 4', 'Zone 5'],
  'Amhara': ['North Gondar', 'South Gondar', 'North Wollo', 'South Wollo', 'West Gojjam', 'East Gojjam', 'North Shewa', 'South Shewa', 'Wag Hemra', 'Awi', 'Bahir Dar'],
  'Benishangul-Gumuz': ['Asosa', 'Bambasi', 'Kamashi', 'Metekel', 'Pawe'],
  'Central Ethiopia': ['Gurage', 'Hadiya', 'Kembata', 'Halaba', 'Silte', 'West Arsi', 'Yem'],
  'Gambella': ['Agnewak', 'Itang', 'Lare', 'Metuma', 'Gambella'],
  'Harari': ['Harari'],
  'Oromia': ['East Shewa', 'West Shewa', 'North Shewa', 'South Shewa', 'Arsi', 'Bale', 'West Hararghe', 'East Hararghe', 'Guji', 'West Guji', 'Buno Bedele', 'West Wellega', 'East Wellega', 'West Wollega', 'East Wollega', 'Horo Guduru Wellega', 'Illubabor', 'Jimma', 'Borena', 'Central Oromia'],
  'Sidama': ['Aleta Wondo', 'Aroresa', 'Chire', 'Dara', 'Lemo', 'Meareb', 'Shebedino', 'Wondo Genet', 'Bombe', 'Hawassa'],
  'Somali': ['Shabelle', 'Fafan', 'Jarar', 'Korahe', 'Liben', 'Dawa', 'Jijiga'],
  'South Ethiopia': ['Gamo', 'Gofa', 'South Omo', 'Ale', 'Wolayita', 'Derashe', 'Burji', 'Amaro'],
  'South West Ethiopia Peoples’': ['Bench Sheko', 'Dawo', 'Kaffa', 'Sheka', 'West Omo', 'Konta', 'Yem', 'Majang'],
  'Tigray': ['Northern', 'Eastern', 'Southern', 'Central', 'Western', 'Mekelle']
};

const Module1UI = {

  /* ── Repeatable rows ──────────────────────────────────────── */

  renumber(container) {
    const label = container.dataset.m1Label || 'Row';
    container.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      row.querySelectorAll('input[name], select[name], textarea[name]').forEach(el => {
        el.name = el.name.replace(/^([a-zA-Z_]+)\[\d+\]/, '$1[' + i + ']');
      });
      const title = row.querySelector('.m1-row-title');
      if (title) title.textContent = label + ' #' + (i + 1);
    });
    const note = container.parentElement && container.parentElement.querySelector('.m1-empty-note');
    if (note) note.style.display = container.children.length ? 'none' : 'block';
  },

  addRow(containerId, tplId) {
    const container = document.getElementById(containerId);
    const tpl = document.getElementById(tplId);
    if (!container || !tpl) return;
    const index = container.querySelectorAll(':scope > .m1-repeat-row').length;
    const node = tpl.content.cloneNode(true);
    node.querySelectorAll('[name]').forEach(el => {
      el.name = el.name.replace(/__IDX__/, String(index));
    });
    container.appendChild(node);
    this.renumber(container);
    const first = container.lastElementChild && container.lastElementChild.querySelector('input, select, textarea');
    if (first) first.focus();
  },

  removeRow(btn) {
    const row = btn.closest('.m1-repeat-row');
    if (!row) return;
    const container = row.parentElement;
    row.remove();
    if (container) this.renumber(container);
  },

  /* ── Conditional toggles ──────────────────────────────────── */

  isForeign(value) {
    const v = String(value || '').trim().toLowerCase();
    return v !== '' && v !== 'ethiopia' && v !== 'ethiopian';
  },

  isEthiopia(value) {
    const v = String(value || '').trim().toLowerCase();
    return v === 'ethiopia' || v === 'ethiopian';
  },

  toggleSpouse() {
    const marital = document.getElementById('marital_status');
    const married = marital && marital.value === 'married';
    document.querySelectorAll('.m1-spouse-block').forEach(block => {
      block.style.display = married ? '' : 'none';
    });
    const note = document.getElementById('m1-spouse-note');
    if (note) note.style.display = married ? 'none' : 'block';
  },

  toggleForeign() {
    const nat = document.getElementById('nationality');
    const foreign = nat ? this.isForeign(nat.value) : false;
    document.querySelectorAll('.m1-foreign-block').forEach(block => {
      block.style.display = foreign ? '' : 'none';
    });
  },

  rebuildZoneList() {
    const region = document.getElementById('residential_region');
    const list = document.getElementById('m1-zone-list');
    if (!list) return;
    const zones = (region && M1_ZONES[region.value]) || [];
    list.innerHTML = zones.map(z => '<option value="' + z.replace(/"/g, '&quot;') + '"></option>').join('');
  },

  cascadeAddress(changed) {
    const zone = document.getElementById('zone_subcity');
    const woreda = document.getElementById('woreda');
    if (changed === 'region') {
      this.rebuildZoneList();
      if (zone) zone.value = '';
      if (woreda) woreda.value = '';
    } else if (changed === 'zone' && woreda) {
      woreda.value = '';
    }
  },

  toggleBenefits(select) {
    const row = select.closest('.m1-repeat-row');
    if (!row) return;
    const wrap = row.querySelector('.m1-benefits');
    if (wrap) wrap.classList.toggle('is-off', select.value !== 'yes');
  },

  toggleEquivalency(select) {
    const row = select.closest('.m1-repeat-row');
    if (!row) return;
    const block = row.querySelector('.m1-equiv-block');
    const country = row.querySelector('[data-m1-country]');
    if (block) block.style.display = (country && !this.isEthiopia(country.value)) ? '' : 'none';
    const needsRef = row.querySelector('.m1-equiv-details');
    if (needsRef) {
      needsRef.classList.toggle('is-on', select.value === 'Equivalency/COC Granted' || select.value === 'Applied / Under Review');
    }
  },

  previewPhoto(input) {
    const preview = document.getElementById('m1-photo-preview');
    if (!preview) return;
    if (input.files && input.files[0]) {
      preview.src = URL.createObjectURL(input.files[0]);
      preview.style.display = 'inline-block';
    }
  },

  /* ── Binding ──────────────────────────────────────────────── */

  init() {
    // Add buttons
    document.querySelectorAll('[data-m1-add]').forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        this.addRow(btn.dataset.m1Add, btn.dataset.m1Tpl);
      });
    });

    // Remove buttons (delegated — works for dynamically added rows)
    document.addEventListener('click', e => {
      const rm = e.target.closest('.m1-remove');
      if (rm) {
        e.preventDefault();
        this.removeRow(rm);
      }
    });

    // Marital status → spouse block
    const marital = document.getElementById('marital_status');
    if (marital) {
      marital.addEventListener('change', () => this.toggleSpouse());
      this.toggleSpouse();
    }

    // Nationality → passport / work permit block
    const nat = document.getElementById('nationality');
    if (nat) {
      nat.addEventListener('change', () => this.toggleForeign());
      this.toggleForeign();
    }

    // Region → zone datalist + cascade reset
    const region = document.getElementById('residential_region');
    if (region) {
      region.addEventListener('change', () => this.cascadeAddress('region'));
      this.rebuildZoneList();
    }
    const zone = document.getElementById('zone_subcity');
    if (zone) {
      zone.addEventListener('change', () => this.cascadeAddress('zone'));
    }

    // Benefit eligibility dimming (delegated)
    document.addEventListener('change', e => {
      if (e.target.matches('[data-m1-eligible]')) this.toggleBenefits(e.target);
    });
    document.querySelectorAll('[data-m1-eligible]').forEach(sel => this.toggleBenefits(sel));

    // Education rows: country → equivalency block; status → details (delegated)
    document.addEventListener('change', e => {
      if (e.target.matches('[data-m1-country]')) this.toggleEquivalency(e.target);
      if (e.target.matches('[data-m1-equiv-status]')) this.toggleEquivalency(e.target);
    });
    document.querySelectorAll('[data-m1-country], [data-m1-equiv-status]').forEach(sel => this.toggleEquivalency(sel));

    // Photo preview
    const photo = document.querySelector('input[name="photo"]');
    if (photo) photo.addEventListener('change', () => this.previewPhoto(photo));

    // Initial renumber of any server-rendered rows
    document.querySelectorAll('[data-m1-rows]').forEach(c => this.renumber(c));
  }
};

/**
 * Client-side mirror of Module 1 step-1 validation (server is authoritative).
 * @returns {boolean} true when the step may proceed
 */
function validateModule1Step1() {
  const issues = [];
  const getVal = name => {
    const el = document.querySelector('[name="' + name + '"]');
    return el ? String(el.value || '').trim() : '';
  };
  const labelFor = name => {
    const el = document.querySelector('[name="' + name + '"]');
    const lbl = el && el.closest('.form-group') && el.closest('.form-group').querySelector('.form-label');
    return lbl ? lbl.textContent.replace('*', '').trim() : name;
  };

  // Date of birth: valid, not future, at least 18.
  const dob = getVal('date_of_birth');
  if (dob) {
    const d = new Date(dob + 'T00:00:00');
    if (isNaN(d.getTime())) {
      issues.push('Date of Birth must be a valid date.');
    } else {
      const now = new Date();
      if (d > now) {
        issues.push('Date of Birth cannot be in the future.');
      } else {
        let age = now.getFullYear() - d.getFullYear();
        const m = now.getMonth() - d.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < d.getDate())) age--;
        if (age < 18) issues.push('Employee must be at least 18 years old.');
      }
    }
  }

  // Phone format (country-code aware).
  const phoneOk = v => {
    const p = v.replace(/[^0-9+]/g, '');
    if (!p) return false; // non-empty input with no digits is invalid
    const pluses = (p.match(/\+/g) || []).length;
    if (pluses > 1 || (pluses === 1 && p.charAt(0) !== '+')) return false;
    if (p.charAt(0) === '+') return /^\+\d{8,15}$/.test(p);
    return /^\d{9,12}$/.test(p);
  };
  ['phone', 'emergency_contact_phone', 'emergency_contact_alternate_phone'].forEach(n => {
    const v = getVal(n);
    if (v && !phoneOk(v)) issues.push(labelFor(n) + ' must be a valid phone number (e.g. 09XXXXXXXX or +2519XXXXXXXX).');
  });

  // Emails.
  ['email', 'work_email'].forEach(n => {
    const v = getVal(n);
    if (v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) issues.push(labelFor(n) + ' must be a valid email address.');
  });

  // National ID format.
  const nid = getVal('national_id');
  if (nid && !/^\d{6,16}$/.test(nid)) {
    issues.push('National ID must be 6–16 digits (Fayda ID is 16 digits).');
  }

  // Expiry dates not in the past.
  ['passport_expiry_date', 'work_permit_expiry_date'].forEach(n => {
    const v = getVal(n);
    if (v) {
      const d = new Date(v + 'T00:00:00');
      if (isNaN(d.getTime())) issues.push(labelFor(n) + ' must be a valid date.');
      else if (v < new Date().toISOString().slice(0, 10)) issues.push(labelFor(n) + ' cannot be in the past.');
    }
  });

  // Foreign nationals → passport + work permit required.
  const nat = getVal('nationality');
  if (nat && Module1UI.isForeign(nat)) {
    if (!getVal('passport_number')) issues.push('Passport Number is required for foreign nationals.');
    if (!getVal('passport_expiry_date')) issues.push('Passport Expiry Date is required for foreign nationals.');
    if (!getVal('work_permit_number')) issues.push('Work Permit / Residence Permit Number is required for foreign nationals.');
    if (!getVal('work_permit_expiry_date')) issues.push('Work Permit / Residence Permit Expiry Date is required for foreign nationals.');
  }

  // Married → spouse required.
  if (getVal('marital_status') === 'married') {
    if (!getVal('spouse_full_name')) issues.push('Spouse Full Name is required when Marital Status is Married.');
    if (!getVal('spouse_date_of_birth')) issues.push('Spouse Date of Birth is required when Marital Status is Married.');
  }

  // Helper: read a field inside a repeatable row.
  const rowVal = (row, suffix) => {
    const el = row.querySelector('[name$="[' + suffix + ']"]');
    return el ? String(el.value || '').trim() : '';
  };

  // Dependents.
  const dep = document.getElementById('m1-dependents');
  if (dep) {
    dep.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      const n = 'Dependent #' + (i + 1);
      const name = rowVal(row, 'full_name');
      const rdob = rowVal(row, 'date_of_birth');
      const rel = rowVal(row, 'relationship');
      const elig = rowVal(row, 'eligible_for_benefits');
      const blank = !name && !rdob && !rel;
      if (blank) return;
      if (!name) issues.push(n + ': Full Name is required.');
      if (!rdob) issues.push(n + ': Date of Birth is required.');
      else if (rdob > new Date().toISOString().slice(0, 10)) issues.push(n + ': Date of Birth cannot be in the future.');
      if (elig !== 'yes' && elig !== 'no') issues.push(n + ': select Yes or No for benefit eligibility.');
      if (elig === 'yes') {
        const checked = row.querySelectorAll('.m1-benefits input[type="checkbox"]:checked');
        if (!checked.length) issues.push(n + ': select at least one Benefit Eligibility Type.');
      }
    });
  }

  // Education & qualifications.
  const edu = document.getElementById('m1-education');
  if (edu) {
    const thisYear = new Date().getFullYear();
    edu.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      const n = 'Qualification #' + (i + 1);
      const level = rowVal(row, 'qualification_level');
      const inst = rowVal(row, 'institution_name');
      const fld = rowVal(row, 'field_of_study');
      const yr = rowVal(row, 'year_of_graduation');
      const ctry = rowVal(row, 'country_of_study');
      const status = rowVal(row, 'equivalency_status');
      const ref = rowVal(row, 'equivalency_reference_number');
      const doc = rowVal(row, 'equivalency_document_path');
      const blank = !level && !inst && !fld && !yr && !ctry && !status && !ref && !doc;
      if (blank) return;
      if (!level) issues.push(n + ': Qualification Level is required.');
      if (!inst) issues.push(n + ': Institution Name is required.');
      if (!fld) issues.push(n + ': Field of Study is required.');
      if (!yr) issues.push(n + ': Year of Graduation is required.');
      else if (!/^\d{4}$/.test(yr) || parseInt(yr, 10) < 1900 || parseInt(yr, 10) > thisYear) {
        issues.push(n + ': Year of Graduation must be a year not in the future (1900–' + thisYear + ').');
      }
      if (!ctry) issues.push(n + ': Country of Study is required.');
      if (ctry && !Module1UI.isEthiopia(ctry)) {
        if (!status || status === 'Not Required (Domestic)') {
          issues.push(n + ': Equivalency/COC Status is required for foreign qualifications.');
        } else if ((status === 'Equivalency/COC Granted' || status === 'Applied / Under Review') && !ref) {
          issues.push(n + ': Equivalency/COC Reference Number is required for this status.');
        }
      }
    });
  }

  // Languages.
  const lang = document.getElementById('m1-languages');
  if (lang) {
    lang.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      const n = 'Language #' + (i + 1);
      const l = rowVal(row, 'language');
      const p = rowVal(row, 'proficiency_level');
      if (!l && !p) return;
      if (!l) issues.push(n + ': Language is required.');
      if (!p) issues.push(n + ': Proficiency Level is required.');
    });
  }

  // Additional emergency contacts.
  const emg = document.getElementById('m1-emergency-extra');
  if (emg) {
    emg.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      const n = 'Additional Emergency Contact #' + (i + 1);
      const name = rowVal(row, 'contact_name');
      const rel = rowVal(row, 'relationship');
      const ph = rowVal(row, 'phone_number');
      if (!name && !rel && !ph) return;
      if (!name) issues.push(n + ': Name is required.');
      if (!rel) issues.push(n + ': Relationship is required.');
      if (!ph) issues.push(n + ': Primary Phone Number is required.');
      else if (!phoneOk(ph)) issues.push(n + ': Primary Phone Number is invalid.');
    });
  }

  // Training & certifications.
  const trn = document.getElementById('m1-trainings');
  if (trn) {
    trn.querySelectorAll(':scope > .m1-repeat-row').forEach((row, i) => {
      const n = 'Training/Certification #' + (i + 1);
      const prog = rowVal(row, 'program_name');
      const provider = rowVal(row, 'provider');
      const date = rowVal(row, 'date');
      if (!prog && !provider && !date) return;
      if (!prog) issues.push(n + ': Program Name is required.');
      if (date && isNaN(new Date(date + 'T00:00:00').getTime())) issues.push(n + ': Date must be a valid date.');
    });
  }

  if (issues.length) {
    alert('Please correct the following:\n\n• ' + issues.join('\n• '));
    return false;
  }
  return true;
}

document.addEventListener('DOMContentLoaded', () => Module1UI.init());
