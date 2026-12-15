/**
 * Multi-Step Form Wizard Engine
 * Washington Healthcare EMDM
 * Progress bar and step navigation.
 */

const FormWizard = {
  currentStep: 0,
  totalSteps: 0,
  form: null,
  steps: [],
  indicators: [],

  init(formSelector) {
    this.form = document.querySelector(formSelector);
    if (!this.form) return;

    this.steps = this.form.querySelectorAll('.wizard-step-content');
    this.indicators = document.querySelectorAll('.wizard-step');
    this.totalSteps = this.steps.length;

    if (this.totalSteps === 0) return;

    // Next buttons
    this.form.querySelectorAll('[data-wizard-next]').forEach(btn => {
      btn.addEventListener('click', () => this.next());
    });

    // Prev buttons
    this.form.querySelectorAll('[data-wizard-prev]').forEach(btn => {
      btn.addEventListener('click', () => this.prev());
    });

    // Step indicator clicks
    this.indicators.forEach((ind, idx) => {
      ind.addEventListener('click', () => {
        if (idx < this.currentStep) {
          this.goTo(idx);
        }
      });
    });

    this.showStep(0);
  },

  showStep(index) {
    this.steps.forEach((step, i) => {
      step.style.display = i === index ? 'block' : 'none';
    });

    this.indicators.forEach((ind, i) => {
      ind.classList.remove('active', 'completed');
      if (i < index) ind.classList.add('completed');
      if (i === index) ind.classList.add('active');
    });

    this.currentStep = index;
    this.updateButtons();
  },

  next() {
    if (this.currentStep < this.totalSteps - 1) {
      // Validate current step
      const currentContent = this.steps[this.currentStep];
      const inputs = currentContent.querySelectorAll('input[required], select[required], textarea[required]');
      let valid = true;
      inputs.forEach(input => {
        if (!input.value.trim()) {
          valid = false;
          input.classList.add('is-invalid');
        } else {
          input.classList.remove('is-invalid');
        }
      });

      if (!valid) {
        Toast.error('Please fill in all required fields before proceeding.');
        return;
      }

      this.showStep(this.currentStep + 1);
    }
  },

  prev() {
    if (this.currentStep > 0) {
      this.showStep(this.currentStep - 1);
    }
  },

  goTo(index) {
    if (index >= 0 && index < this.totalSteps) {
      this.showStep(index);
    }
  },

  updateButtons() {
    const prevBtn = this.form.querySelector('[data-wizard-prev]');
    const nextBtn = this.form.querySelector('[data-wizard-next]');
    const submitBtn = this.form.querySelector('[data-wizard-submit]');

    if (prevBtn) prevBtn.style.display = this.currentStep === 0 ? 'none' : 'inline-flex';
    if (nextBtn) nextBtn.style.display = this.currentStep === this.totalSteps - 1 ? 'none' : 'inline-flex';
    if (submitBtn) submitBtn.style.display = this.currentStep === this.totalSteps - 1 ? 'inline-flex' : 'none';
  }
};

/**
 * Form loading state handler.
 */
document.querySelectorAll('form[data-loading]').forEach(form => {
  form.addEventListener('submit', (e) => {
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.disabled = true;
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
      submitBtn.dataset.originalText = originalText;
    }
  });
});
