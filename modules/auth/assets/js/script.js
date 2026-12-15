document.addEventListener('DOMContentLoaded', function () {

  const totalSteps = 4;
  let currentStep = 1;

  const form = document.getElementById('registrationForm');
  const stepPanels = document.querySelectorAll('.form-step[data-step-panel]');
  const stepItems = document.querySelectorAll('.step-item');
  const stepTrackFill = document.getElementById('stepTrackFill');
  const currentStepNum = document.getElementById('currentStepNum');

  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');
  const submitBtn = document.getElementById('submitBtn');
  const formNav = document.getElementById('formNav');
  const restartBtn = document.getElementById('restartBtn');

  // Fields required within each step, used for per-step validation
  const stepFieldMap = {
    1: ['firstName', 'lastName', 'dob', 'gender', 'nationalId', 'nationality'],
    2: ['email', 'phone', 'address', 'city', 'state', 'postalCode', 'emergencyName', 'emergencyRelation', 'emergencyPhone'],
    3: ['joinDate', 'employmentType', 'department', 'jobTitle', 'workLocation', 'salary'],
    4: ['confirmCheck']
  };

  function getPanel(step) {
    return document.querySelector(`.form-step[data-step-panel="${step}"]`);
  }

  function validateStep(step) {
    let valid = true;
    const ids = stepFieldMap[step] || [];
    ids.forEach(function (id) {
      const field = document.getElementById(id);
      if (!field) return;

      let fieldValid;
      if (field.type === 'checkbox') {
        fieldValid = field.checked;
      } else {
        fieldValid = field.checkValidity();
      }

      field.classList.toggle('is-invalid', !fieldValid);
      field.classList.toggle('is-valid', fieldValid);

      if (!fieldValid) valid = false;
    });
    return valid;
  }

  function updateTracker() {
    const fillPercent = ((currentStep - 1) / (totalSteps - 1)) * 100;
    stepTrackFill.style.width = fillPercent + '%';

    stepItems.forEach(function (item) {
      const step = parseInt(item.getAttribute('data-step'), 10);
      item.classList.remove('active', 'completed');
      if (step < currentStep) {
        item.classList.add('completed');
      } else if (step === currentStep) {
        item.classList.add('active');
      }
    });

    currentStepNum.textContent = currentStep;
  }

  function showStep(step) {
    stepPanels.forEach(function (panel) {
      panel.classList.remove('active');
    });
    const target = getPanel(step);
    if (target) target.classList.add('active');

    prevBtn.disabled = step === 1;

    if (step === totalSteps) {
      nextBtn.classList.add('d-none');
      submitBtn.classList.remove('d-none');
      buildReviewSummary();
    } else {
      nextBtn.classList.remove('d-none');
      submitBtn.classList.add('d-none');
    }

    updateTracker();
    window.scrollTo({ top: document.querySelector('.registration-card').offsetTop - 20, behavior: 'smooth' });
  }

  function fieldValue(id) {
    const el = document.getElementById(id);
    if (!el) return '';
    if (el.tagName === 'SELECT') {
      return el.value || '—';
    }
    return el.value ? el.value : '—';
  }

  function buildReviewSummary() {
    const container = document.getElementById('reviewSummary');

    const groups = [
      {
        title: 'Personal',
        rows: [
          ['Name', fieldValue('firstName') + ' ' + fieldValue('lastName')],
          ['Date of birth', fieldValue('dob')],
          ['Gender', fieldValue('gender')],
          ['National ID', fieldValue('nationalId')],
          ['Nationality', fieldValue('nationality')]
        ]
      },
      {
        title: 'Contact',
        rows: [
          ['Email', fieldValue('email')],
          ['Phone', fieldValue('phone')],
          ['Address', fieldValue('address') + ', ' + fieldValue('city')],
          ['State / Postal', fieldValue('state') + ' ' + fieldValue('postalCode')],
          ['Emergency contact', fieldValue('emergencyName') + ' (' + fieldValue('emergencyRelation') + ')']
        ]
      },
      {
        title: 'Employment',
        rows: [
          ['Department', fieldValue('department')],
          ['Job title', fieldValue('jobTitle')],
          ['Employment type', fieldValue('employmentType')],
          ['Work location', fieldValue('workLocation')],
          ['Join date', fieldValue('joinDate')],
          ['Salary', fieldValue('salary') !== '—' ? '$' + fieldValue('salary') : '—']
        ]
      }
    ];

    container.innerHTML = groups.map(function (group) {
      const rowsHtml = group.rows.map(function (row) {
        return `<div class="review-row"><span class="k">${row[0]}</span><span class="v">${row[1]}</span></div>`;
      }).join('');
      return `<div class="review-group"><h6>${group.title}</h6>${rowsHtml}</div>`;
    }).join('');
  }

  nextBtn.addEventListener('click', function () {
    if (!validateStep(currentStep)) return;
    if (currentStep < totalSteps) {
      currentStep++;
      showStep(currentStep);
    }
  });

  prevBtn.addEventListener('click', function () {
    if (currentStep > 1) {
      currentStep--;
      showStep(currentStep);
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validateStep(totalSteps)) return;

    // Hide all panels and nav, show success panel
    stepPanels.forEach(function (panel) { panel.classList.remove('active'); });
    getPanel('success').classList.add('active');
    formNav.classList.add('d-none');
    document.getElementById('stepTracker').classList.add('d-none');
  });

  restartBtn.addEventListener('click', function () {
    form.reset();
    document.querySelectorAll('.form-control, .form-select').forEach(function (el) {
      el.classList.remove('is-valid', 'is-invalid');
    });
    document.getElementById('stepTracker').classList.remove('d-none');
    formNav.classList.remove('d-none');
    currentStep = 1;
    showStep(currentStep);
  });

  // Init
  showStep(currentStep);
});
