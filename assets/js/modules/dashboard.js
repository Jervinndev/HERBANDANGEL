document.addEventListener('DOMContentLoaded', () => {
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
    new Chart(sales.canvas, {
      type: 'line',
      data: {
        labels: sales.labels,
        datasets: [{
          label: 'Sales (₱)',
          data: sales.values,
          borderColor: green,
          backgroundColor: '#DCFCE7',
          fill: true,
          tension: .35,
          pointRadius: 3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: '#eef1ef'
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
  }

  const parts = chartData('parts');
  if (parts) {
    new Chart(parts.canvas, {
      type: 'bar',
      data: {
        labels: parts.labels,
        datasets: [{
          data: parts.values,
          backgroundColor: ['#14532D', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC'],
          borderRadius: 5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
          legend: {
            display: false
          }
        },
        scales: {
          x: {
            beginAtZero: true,
            grid: {
              color: '#eef1ef'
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
  }
});
