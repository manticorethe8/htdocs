/**
 * Core Application JavaScript
 * Washington Healthcare EMDM
 */

const EMDM = {
  version: '5.1.0',
  baseUrl: window.BASE_URL || '',

  /**
   * Initialize the application.
   */
  init() {
    this.initTooltips();
    this.initConfirmDialogs();
    this.initAutoHide();
    console.log(`Washington Healthcare EMDM v${this.version} initialized.`);
  },

  /**
   * Simple tooltip initialization.
   */
  initTooltips() {
    document.querySelectorAll('[data-tooltip]').forEach(el => {
      el.addEventListener('mouseenter', (e) => {
        const text = e.target.dataset.tooltip;
        let tip = document.createElement('div');
        tip.className = 'emdm-tooltip';
        tip.textContent = text;
        tip.style.cssText = 'position:fixed;background:#1a1a2e;color:#fff;padding:6px 10px;border-radius:6px;font-size:12px;z-index:99999;pointer-events:none;white-space:nowrap;';
        document.body.appendChild(tip);
        const rect = e.target.getBoundingClientRect();
        tip.style.left = (rect.left + rect.width / 2 - tip.offsetWidth / 2) + 'px';
        tip.style.top = (rect.top - tip.offsetHeight - 6) + 'px';
        e.target._tooltip = tip;
      });
      el.addEventListener('mouseleave', (e) => {
        if (e.target._tooltip) {
          e.target._tooltip.remove();
          e.target._tooltip = null;
        }
      });
    });
  },

  /**
   * Initialize confirm dialogs on elements with data-confirm.
   */
  initConfirmDialogs() {
    document.querySelectorAll('[data-confirm]').forEach(el => {
      el.addEventListener('click', (e) => {
        const message = el.dataset.confirm;
        if (!confirm(message)) {
          e.preventDefault();
        }
      });
    });
  },

  /**
   * Auto-hide elements with data-auto-hide after N milliseconds.
   */
  initAutoHide() {
    document.querySelectorAll('[data-auto-hide]').forEach(el => {
      const delay = parseInt(el.dataset.autoHide, 10) || 5000;
      setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 500ms';
        setTimeout(() => el.remove(), 500);
      }, delay);
    });
  },

  /**
   * Format a number as currency.
   * @param {number} amount
   * @param {string} currency
   * @returns {string}
   */
  formatMoney(amount, currency = 'ETB') {
    return currency + ' ' + Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  },

  /**
   * Format a date string.
   * @param {string} dateStr
   * @returns {string}
   */
  formatDate(dateStr) {
    if (!dateStr) return 'N/A';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  },

  /**
   * Debounce a function.
   * @param {Function} fn
   * @param {number} delay
   * @returns {Function}
   */
  debounce(fn, delay = 300) {
    let timer;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  },

  /**
   * Serialize a form to a plain object.
   * @param {HTMLFormElement} form
   * @returns {Object}
   */
  serializeForm(form) {
    const data = {};
    const formData = new FormData(form);
    formData.forEach((value, key) => {
      if (data[key]) {
        if (!Array.isArray(data[key])) data[key] = [data[key]];
        data[key].push(value);
      } else {
        data[key] = value;
      }
    });
    return data;
  },

  /**
   * Fetch API wrapper with CSRF if needed.
   * @param {string} url
   * @param {Object} options
   * @returns {Promise}
   */
  async fetch(url, options = {}) {
    const defaults = {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    };
    const response = await fetch(url, { ...defaults, ...options });
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    return response.json();
  }
};

document.addEventListener('DOMContentLoaded', () => EMDM.init());
