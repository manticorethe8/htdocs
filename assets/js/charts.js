/**
 * Chart.js Wrapper
 * Washington Healthcare EMDM
 * Bar, line, doughnut charts for dashboards.
 */

const EMDMCharts = {
  defaults: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        position: 'bottom',
        labels: {
          font: { family: "'Inter', sans-serif", size: 12 },
          padding: 16,
          usePointStyle: true,
        }
      },
      tooltip: {
        backgroundColor: '#1a1a2e',
        titleFont: { family: "'Poppins', sans-serif", size: 13 },
        bodyFont: { family: "'Inter', sans-serif", size: 12 },
        padding: 12,
        cornerRadius: 8,
      }
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { font: { family: "'Inter', sans-serif", size: 11 }, color: '#6b7280' }
      },
      y: {
        border: { display: false },
        grid: { color: '#e2e8f0' },
        ticks: { font: { family: "'Inter', sans-serif", size: 11 }, color: '#6b7280' }
      }
    }
  },

  colors: {
    primary: '#1b3a6b',
    secondary: '#2e86ab',
    accent: '#00c9a7',
    warning: '#f4a261',
    danger: '#e63946',
    success: '#2dc653',
    muted: '#e2e8f0'
  },

  bar(canvasId, labels, datasets) {
    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return null;

    return new Chart(ctx, {
      type: 'bar',
      data: { labels, datasets },
      options: {
        ...this.defaults,
        scales: {
          ...this.defaults.scales,
          y: { ...this.defaults.scales.y, beginAtZero: true }
        }
      }
    });
  },

  line(canvasId, labels, datasets) {
    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return null;

    return new Chart(ctx, {
      type: 'line',
      data: { labels, datasets },
      options: {
        ...this.defaults,
        elements: { line: { tension: 0.4 }, point: { radius: 4, hoverRadius: 6 } },
        scales: {
          ...this.defaults.scales,
          y: { ...this.defaults.scales.y, beginAtZero: true }
        }
      }
    });
  },

  doughnut(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return null;

    return new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data,
          backgroundColor: [this.colors.primary, this.colors.secondary, this.colors.accent, this.colors.warning, this.colors.danger, this.colors.success],
          borderWidth: 0,
          hoverOffset: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { font: { family: "'Inter', sans-serif", size: 12 }, padding: 16, usePointStyle: true }
          }
        }
      }
    });
  }
};
