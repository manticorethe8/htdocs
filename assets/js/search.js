/**
 * Live Search Controller
 * Washington Healthcare EMDM
 * Debounced search with 300ms delay.
 */

const LiveSearch = {
  init(inputSelector, targetSelector, options = {}) {
    const input = document.querySelector(inputSelector);
    const target = document.querySelector(targetSelector);
    if (!input || !target) return;

    const debouncedSearch = EMDM.debounce((query) => {
      this.performSearch(target, query, options);
    }, options.delay || 300);

    input.addEventListener('input', (e) => {
      debouncedSearch(e.target.value.trim());
    });

    if (options.clearBtn) {
      const clearBtn = document.querySelector(options.clearBtn);
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          input.value = '';
          this.performSearch(target, '', options);
          input.focus();
        });
      }
    }
  },

  performSearch(target, query, options) {
    const items = target.querySelectorAll(options.itemSelector || '.searchable-item');
    const fields = options.searchFields || ['.searchable-text'];
    let visibleCount = 0;

    items.forEach(item => {
      let match = false;
      for (const field of fields) {
        const el = item.querySelector(field);
        if (el && el.textContent.toLowerCase().includes(query.toLowerCase())) {
          match = true;
          break;
        }
      }
      item.style.display = match ? '' : 'none';
      if (match) visibleCount++;
    });

    // Show/hide empty state
    const emptyState = target.querySelector('.search-empty-state');
    if (emptyState) {
      emptyState.style.display = visibleCount === 0 && query ? '' : 'none';
    }

    if (options.onSearch) {
      options.onSearch(query, visibleCount);
    }
  }
};
