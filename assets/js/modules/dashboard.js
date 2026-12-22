const dashboardCharts = [];
let dashboardSalesChart = null;
let dashboardPartsChart = null;
let dashboardThemeController = null;

const clearDashboardCharts = () => {
  dashboardThemeController?.abort();
  dashboardThemeController = null;
  dashboardCharts.forEach((chart) => chart.destroy());
  dashboardCharts.length = 0;
  dashboardSalesChart = null;
  dashboardPartsChart = null;
};

const initializeDashboardPage = () => {
  if (document.querySelector('.main-column')?.dataset.pageView !== 'dashboard') return;
  clearDashboardCharts();

  const chartData = (name) => {
    const container = document.querySelector(`[data-dashboard-chart="${name}"]`);
    const canvas = container?.querySelector('canvas');
    if (!container || !canvas) return null;
    return {
      canvas,
      labels: JSON.parse(container.dataset.labels || '[]'),
      values: JSON.parse(container.dataset.values || '[]')
    };
  };

  const sales = chartData('sales');
  if (sales) {
    const green = '#16A34A';
    const darkMode = document.documentElement.dataset.theme === 'dark';
    const themeStyles = getComputedStyle(document.documentElement);
    dashboardSalesChart = new Chart(sales.canvas, {
      type: 'line',
      data: {
        labels: sales.labels,
        datasets: [{
          label: 'Sales (₱)',
          data: sales.values,
          borderColor: green,
          backgroundColor: darkMode
            ? 'rgba(34, 197, 94, .16)'
            : '#DCFCE7',
          fill: true,
          tension: .35,
          pointRadius: 3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        color: darkMode ? themeStyles.getPropertyValue('--muted').trim() : '#666',
        plugins: {
          legend: {
            display: false
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: darkMode ? themeStyles.getPropertyValue('--soft-border').trim() : '#eef1ef'
            }
          },
          x: {
            grid: {
              display: false
            }
          }
        }
      }
    });
    dashboardCharts.push(dashboardSalesChart);
  }

  const parts = chartData('parts');
  if (parts) {
    const darkMode = document.documentElement.dataset.theme === 'dark';
    const themeStyles = getComputedStyle(document.documentElement);
    dashboardPartsChart = new Chart(parts.canvas, {
      type: 'bar',
      data: {
        labels: parts.labels,
        datasets: [{
          data: parts.values,
          backgroundColor: darkMode
            ? ['#4B8F61', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC']
            : ['#14532D', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC'],
          borderRadius: 5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        color: darkMode ? themeStyles.getPropertyValue('--muted').trim() : '#666',
        plugins: {
          legend: {
            display: false
          }
        },
        scales: {
          x: {
            beginAtZero: true,
            grid: {
              color: darkMode ? themeStyles.getPropertyValue('--soft-border').trim() : '#eef1ef'
            }
          },
          y: {
            grid: {
              display: false
            }
          }
        }
      }
    });
    dashboardCharts.push(dashboardPartsChart);
  }

  const updateChartTheme = () => {
    const styles = getComputedStyle(document.documentElement);
    const darkMode = document.documentElement.dataset.theme === 'dark';
    const textColor = darkMode ? styles.getPropertyValue('--muted').trim() : '#666';
    const gridColor = darkMode ? styles.getPropertyValue('--soft-border').trim() : '#eef1ef';

    dashboardCharts.forEach((chart) => {
      chart.options.color = textColor;
      Object.values(chart.options.scales || {}).forEach((scale) => {
        scale.ticks = { ...scale.ticks, color: textColor };
        if (scale.grid && scale.grid.display !== false) scale.grid.color = gridColor;
      });
      if (chart === dashboardSalesChart) {
        chart.data.datasets[0].backgroundColor = darkMode
          ? 'rgba(34, 197, 94, .16)'
          : '#DCFCE7';
      }
      if (chart === dashboardPartsChart) {
        chart.data.datasets[0].backgroundColor = darkMode
          ? ['#4B8F61', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC']
          : ['#14532D', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC'];
      }
      chart.update('none');
    });
  };

  dashboardThemeController = new AbortController();
  window.addEventListener('ham-theme-change', updateChartTheme, {
    signal: dashboardThemeController.signal
  });
  updateChartTheme();
};

window.addEventListener('ham:before-page-change', clearDashboardCharts);
window.addEventListener('ham:page-loaded', initializeDashboardPage);
