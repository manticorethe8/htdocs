/**
 * Client-Side Validation Engine
 * Washington Healthcare EMDM
 * Matches server-side validation rules.
 */

const Validation = {
  rules: {},

  init(formSelector) {
    const form = document.querySelector(formSelector);
    if (!form) return;

    form.querySelectorAll('input, select, textarea').forEach(field => {
      field.addEventListener('blur', () => this.validateField(field));
      field.addEventListener('input', () => {
        if (field.classList.contains('is-invalid')) {
          this.validateField(field);
        }
      });
    });

    form.addEventListener('submit', (e) => {
      if (!this.validateForm(form)) {
        e.preventDefault();
        Toast.error('Please correct the errors before submitting.');
      }
    });
  },

  validateField(field) {
    const rules = (field.dataset.validate || '').split('|');
    let isValid = true;
    let errorMsg = '';

    for (const rule of rules) {
      const [ruleName, arg] = rule.split(':');
      const result = this.checkRule(field, ruleName, arg);
      if (!result.valid) {
        isValid = false;
        errorMsg = result.message;
        break;
      }
    }

    this.setFieldState(field, isValid, errorMsg);
    return isValid;
  },

  validateForm(form) {
    let isValid = true;
    form.querySelectorAll('input[data-validate], select[data-validate], textarea[data-validate]').forEach(field => {
      if (!this.validateField(field)) {
        isValid = false;
      }
    });
    return isValid;
  },

  checkRule(field, ruleName, arg) {
    const value = field.value.trim();
    const label = field.closest('.form-group')?.querySelector('.form-label')?.textContent || field.name;

    switch (ruleName) {
      case 'required':
        if (!value) return { valid: false, message: `${label} is required.` };
        break;
      case 'email':
        if (value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
          return { valid: false, message: `${label} must be a valid email.` };
        }
        break;
      case 'phone':
        if (value && !/^(?:\+2519\d{8}|09\d{8})$/.test(value)) {
          return { valid: false, message: `${label} must be a valid phone number.` };
        }
        break;
      case 'min':
        if (value && value.length < parseInt(arg)) {
          return { valid: false, message: `${label} must be at least ${arg} characters.` };
        }
        break;
      case 'max':
        if (value && value.length > parseInt(arg)) {
          return { valid: false, message: `${label} must not exceed ${arg} characters.` };
        }
        break;
      case 'numeric':
        if (value && isNaN(value)) {
          return { valid: false, message: `${label} must be a number.` };
        }
        break;
      case 'date':
        if (value && !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
          return { valid: false, message: `${label} must be a valid date (YYYY-MM-DD).` };
        }
        break;
      case 'match':
        const matchField = document.querySelector(`[name="${arg}"]`);
        if (matchField && value !== matchField.value) {
          return { valid: false, message: `${label} does not match.` };
        }
        break;
      case 'password':
        if (value) {
          if (value.length < 8) return { valid: false, message: `${label} must be at least 8 characters.` };
          if (!/[A-Z]/.test(value)) return { valid: false, message: `${label} must contain an uppercase letter.` };
          if (!/[a-z]/.test(value)) return { valid: false, message: `${label} must contain a lowercase letter.` };
          if (!/[0-9]/.test(value)) return { valid: false, message: `${label} must contain a number.` };
          if (!/[^A-Za-z0-9]/.test(value)) return { valid: false, message: `${label} must contain a special character.` };
        }
        break;
    }

    return { valid: true, message: '' };
  },

  setFieldState(field, isValid, message) {
    field.classList.remove('is-valid', 'is-invalid');
    field.classList.add(isValid ? 'is-valid' : 'is-invalid');

    const group = field.closest('.form-group');
    if (!group) return;

    let feedback = group.querySelector('.invalid-feedback');
    if (!feedback) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      group.appendChild(feedback);
    }
    feedback.textContent = message;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-validate]').forEach(form => {
    Validation.init(form);
  });
});
