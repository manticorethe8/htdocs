/**
 * Toast Notification System
 * Washington Healthcare EMDM
 * Success, error, warning, and info toasts.
 */

const Toast = {
  container: null,

  init() {
    this.container = document.querySelector('.toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  },

  show(message, type = 'info', title = '', duration = 5000) {
    if (!this.container) this.init();

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    const icons = {
      success: '✓',
      error: '✕',
      warning: '!',
      info: 'ℹ'
    };

    toast.innerHTML = `
      <div class="toast-icon">${icons[type] || icons.info}</div>
      <div class="toast-content">
        ${title ? `<div class="toast-title">${title}</div>` : ''}
        <div class="toast-message">${message}</div>
      </div>
      <button class="toast-close" onclick="Toast.dismiss(this.parentElement)">×</button>
    `;

    this.container.appendChild(toast);

    if (duration > 0) {
      setTimeout(() => this.dismiss(toast), duration);
    }
  },

  success(message, title = 'Success') {
    this.show(message, 'success', title);
  },

  error(message, title = 'Error') {
    this.show(message, 'error', title);
  },

  warning(message, title = 'Warning') {
    this.show(message, 'warning', title);
  },

  info(message, title = 'Info') {
    this.show(message, 'info', title);
  },

  dismiss(toast) {
    if (!toast) return;
    toast.classList.add('hiding');
    setTimeout(() => toast.remove(), 300);
  }
};

// Auto-show flash messages
document.addEventListener('DOMContentLoaded', () => {
  Toast.init();

  const flashEls = document.querySelectorAll('[data-flash-message]');
  flashEls.forEach((el) => {
    const message = el.dataset.flashMessage;
    const type = el.dataset.flashType || 'info';
    if (message) {
      Toast.show(message, type, type.charAt(0).toUpperCase() + type.slice(1));
    }
  });
});
