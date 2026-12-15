/**
 * Table Controller
 * Washington Healthcare EMDM
 * Sort, filter, paginate, and CSV export.
 */

const DataTable = {
  init(tableSelector) {
    const table = document.querySelector(tableSelector);
    if (!table) return;

    const wrapper = table.closest('.table-wrapper');
    if (!wrapper) return;

    // Sorting
    table.querySelectorAll('th.sortable').forEach(th => {
      th.addEventListener('click', () => this.sort(table, th));
    });

    // Search filter
    const searchInput = wrapper.querySelector('.table-search');
    if (searchInput) {
      searchInput.addEventListener('input', EMDM.debounce(() => this.filter(table, searchInput.value), 300));
    }

    // Pagination
    const pagination = wrapper.querySelector('.pagination-controls');
    if (pagination) {
      this.setupPagination(table, pagination);
    }

    // Export
    const exportBtn = wrapper.querySelector('.table-export');
    if (exportBtn) {
      exportBtn.addEventListener('click', () => this.exportCSV(table));
    }

    // Store original rows
    table._originalRows = Array.from(table.querySelectorAll('tbody tr'));
    this.paginate(table, 1);
  },

  sort(table, th) {
    const colIndex = Array.from(th.parentNode.children).indexOf(th);
    const isAsc = !th.classList.contains('sort-asc');

    // Reset all headers
    table.querySelectorAll('th').forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
    th.classList.add(isAsc ? 'sort-asc' : 'sort-desc');

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    rows.sort((a, b) => {
      const aVal = a.children[colIndex]?.textContent.trim() || '';
      const bVal = b.children[colIndex]?.textContent.trim() || '';
      const aNum = parseFloat(aVal.replace(/[^0-9.-]/g, ''));
      const bNum = parseFloat(bVal.replace(/[^0-9.-]/g, ''));

      if (!isNaN(aNum) && !isNaN(bNum)) {
        return isAsc ? aNum - bNum : bNum - aNum;
      }
      return isAsc ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
    });

    const tbody = table.querySelector('tbody');
    rows.forEach(row => tbody.appendChild(row));
    this.paginate(table, 1);
  },

  filter(table, query) {
    const rows = table._originalRows || Array.from(table.querySelectorAll('tbody tr'));
    const lowerQuery = query.toLowerCase();

    rows.forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(lowerQuery) ? '' : 'none';
    });

    this.paginate(table, 1);
  },

  setupPagination(table, paginationEl) {
    const pageSize = parseInt(table.dataset.pageSize) || 25;
    table._pageSize = pageSize;

    paginationEl.addEventListener('click', (e) => {
      const btn = e.target.closest('.pagination-btn');
      if (!btn) return;
      const page = parseInt(btn.dataset.page);
      if (page) this.paginate(table, page);
    });
  },

  paginate(table, page) {
    const pageSize = table._pageSize || 25;
    const visibleRows = Array.from(table.querySelectorAll('tbody tr')).filter(r => r.style.display !== 'none');
    const totalPages = Math.ceil(visibleRows.length / pageSize) || 1;
    page = Math.max(1, Math.min(page, totalPages));

    visibleRows.forEach((row, index) => {
      const start = (page - 1) * pageSize;
      const end = start + pageSize;
      row.style.display = (index >= start && index < end) ? '' : 'none';
    });

    // Update pagination UI
    const wrapper = table.closest('.table-wrapper');
    const infoEl = wrapper?.querySelector('.pagination-info');
    if (infoEl) {
      const start = visibleRows.length ? (page - 1) * pageSize + 1 : 0;
      const end = Math.min(page * pageSize, visibleRows.length);
      infoEl.textContent = `Showing ${start}-${end} of ${visibleRows.length}`;
    }

    const controls = wrapper?.querySelector('.pagination-controls');
    if (controls) {
      controls.innerHTML = this.buildPaginationHTML(page, totalPages);
    }
  },

  buildPaginationHTML(current, total) {
    let html = '';
    html += `<button class="pagination-btn" data-page="${current - 1}" ${current === 1 ? 'disabled' : ''}>Prev</button>`;

    for (let i = 1; i <= total; i++) {
      if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
        html += `<button class="pagination-btn ${i === current ? 'active' : ''}" data-page="${i}">${i}</button>`;
      } else if (i === current - 2 || i === current + 2) {
        html += `<span class="pagination-btn" disabled>...</span>`;
      }
    }

    html += `<button class="pagination-btn" data-page="${current + 1}" ${current === total ? 'disabled' : ''}>Next</button>`;
    return html;
  },

  exportCSV(table) {
    const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim()).join(',');
    const rows = Array.from(table.querySelectorAll('tbody tr'))
      .filter(r => r.style.display !== 'none')
      .map(row => {
        return Array.from(row.querySelectorAll('td')).map(td => {
          let text = td.textContent.trim().replace(/,/g, ' ');
          return `"${text}"`;
        }).join(',');
      });

    const csv = [headers, ...rows].join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'export.csv';
    a.click();
    URL.revokeObjectURL(url);

    Toast.success('Table exported to CSV.');
  }
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.data-table').forEach(table => DataTable.init(table));
});
