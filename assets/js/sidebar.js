/**
 * Sidebar Controller
 * Washington Healthcare EMDM
 * Toggle, collapse, and mobile drawer with overlay.
 */

const Sidebar = {
  sidebar: null,
  overlay: null,
  mainContent: null,
  isCollapsed: false,

  init() {
    this.sidebar = document.querySelector('.sidebar');
    this.overlay = document.querySelector('.sidebar-overlay');
    this.mainContent = document.querySelector('.main-content');

    if (!this.sidebar) return;

    // Toggle button
    const toggleBtn = this.sidebar.querySelector('.toggle-btn');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => this.toggle());
    }

    // Mobile hamburger
    const mobileToggle = document.querySelector('.mobile-toggle');
    if (mobileToggle) {
      mobileToggle.addEventListener('click', () => this.openMobile());
    }

    // Overlay click
    if (this.overlay) {
      this.overlay.addEventListener('click', () => this.closeMobile());
    }

    // Submenu toggles
    this.sidebar.querySelectorAll('.nav-item[data-submenu]').forEach(item => {
      item.addEventListener('click', (e) => {
        if (window.innerWidth > 991 || this.isCollapsed) {
          e.preventDefault();
          item.classList.toggle('open');
          const submenu = item.nextElementSibling;
          if (submenu && submenu.classList.contains('nav-submenu')) {
            submenu.classList.toggle('open');
          }
        }
      });
    });

    // Restore state
    const saved = localStorage.getItem('emdm_sidebar_collapsed');
    if (saved === 'true') {
      this.collapse();
    }
  },

  toggle() {
    if (this.isCollapsed) {
      this.expand();
    } else {
      this.collapse();
    }
  },

  collapse() {
    this.isCollapsed = true;
    this.sidebar.classList.add('collapsed');
    if (this.mainContent) this.mainContent.classList.add('collapsed');
    localStorage.setItem('emdm_sidebar_collapsed', 'true');
  },

  expand() {
    this.isCollapsed = false;
    this.sidebar.classList.remove('collapsed');
    if (this.mainContent) this.mainContent.classList.remove('collapsed');
    localStorage.setItem('emdm_sidebar_collapsed', 'false');
  },

  openMobile() {
    this.sidebar.classList.add('mobile-open');
    if (this.overlay) this.overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  },

  closeMobile() {
    this.sidebar.classList.remove('mobile-open');
    if (this.overlay) this.overlay.classList.remove('active');
    document.body.style.overflow = '';
  }
};

document.addEventListener('DOMContentLoaded', () => Sidebar.init());
