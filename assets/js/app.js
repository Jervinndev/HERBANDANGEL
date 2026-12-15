document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const sidebar = document.getElementById(button.dataset.sidebarToggle || 'sidebar');
      sidebar?.classList.toggle('sidebar-open');
    });
  });

  document.querySelectorAll('[data-confirm]').forEach((el) => {
    if (el instanceof HTMLFormElement) {
      el.addEventListener('submit', (event) => {
        if (!window.confirm(el.dataset.confirm || 'Are you sure?')) event.preventDefault();
      });
      return;
    }
    el.addEventListener('click', (event) => {
      if (!window.confirm(el.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });
});

window.appFetch = (input, options = {}) => {
  const headers = new Headers(options.headers || {});
  const token = document.querySelector('meta[name="csrf-token"]')?.content;
  if (token) headers.set('X-CSRF-Token', token);
  return window.fetch(input, { ...options, headers });
};

window.showFlash = (type, message) => {
  const flashTypes = { success: 'success', danger: 'danger', error: 'danger', warning: 'warning', info: 'info' };
  const alertType = Object.prototype.hasOwnProperty.call(flashTypes, type) ? flashTypes[type] : 'info';
  let container = document.querySelector('[data-flash-container]');
  if (!container) {
    const content = document.querySelector('.content');
    if (!content) return;
    container = document.createElement('div');
    container.dataset.flashContainer = '';
    content.prepend(container);
  }
  const alert = document.createElement('div');
  alert.className = `alert alert-${alertType} alert-dismissible fade show`;
  alert.setAttribute('role', 'alert');
  alert.append(document.createTextNode(String(message)));
  const close = document.createElement('button');
  close.type = 'button';
  close.className = 'btn-close';
  close.setAttribute('data-bs-dismiss', 'alert');
  close.setAttribute('aria-label', 'Close');
  alert.append(close);
  container.prepend(alert);
};
