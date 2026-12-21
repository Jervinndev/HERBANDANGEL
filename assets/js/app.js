document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.management-toggle').forEach((toggle) => {
    toggle.addEventListener('shown.bs.dropdown', () => {
      document.body.classList.add('management-menu-open');
    });
    toggle.addEventListener('hidden.bs.dropdown', () => {
      document.body.classList.remove('management-menu-open');
    });
  });
  const sidebarStyleKey = 'ham-sidebar-style';
  const applySidebarStyle = (style) => {
    const labeled = style === 'labeled';
    document.body.classList.toggle('sidebar-labeled', labeled);
    document.querySelectorAll('[data-sidebar-style-label]').forEach((label) => {
      label.textContent = labeled ? 'Use icon sidebar' : 'Use labeled sidebar';
    });
  };
  applySidebarStyle(window.localStorage.getItem(sidebarStyleKey) || 'compact');
  document.querySelectorAll('[data-sidebar-style-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const nextStyle = document.body.classList.contains('sidebar-labeled') ? 'compact' : 'labeled';
      window.localStorage.setItem(sidebarStyleKey, nextStyle);
      applySidebarStyle(nextStyle);
    });
  });
  document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const sidebar = document.getElementById(button.dataset.sidebarToggle || 'sidebar');
      sidebar?.classList.toggle('sidebar-open');
    });
  });

  document.querySelectorAll('[data-confirm]').forEach((el) => {
    if (el.matches('[data-bulk-delete-form]')) return;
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

  document.querySelectorAll('[data-app-flash]').forEach((alert) => {
    window.setTimeout(() => {
    alert.classList.remove('show');
    window.setTimeout(() => alert.remove(), 180);
    }, 4500);
  });

  document.querySelectorAll('[data-permission-preset]').forEach((button) => {
    button.addEventListener('click', () => {
      const shouldCheck = button.dataset.permissionPreset === 'grant';
      document.querySelectorAll('input[name^="permissions["][type="checkbox"]').forEach((checkbox) => {
        checkbox.checked = shouldCheck;
      });
    });
  });

  document.querySelectorAll('[data-bulk-delete-form]').forEach((form) => {
    const scope = form.closest('.card');
    const allCheckbox = scope?.querySelector('[data-bulk-delete-select-all]');
    const rows = Array.from(scope?.querySelectorAll('[data-bulk-delete-row]') || []);
    const checkboxes = Array.from(scope?.querySelectorAll('[data-bulk-delete-checkbox]') || [])
      .filter((checkbox) => !checkbox.disabled);
    const button = form.querySelector('[data-bulk-delete-button]');
    const count = form.querySelector('[data-bulk-delete-count]');
    const values = form.querySelector('[data-bulk-delete-values]');

    const updateSelection = () => {
      const selectedIds = new Set(
        checkboxes.filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value)
      );
      rows.forEach((row) => {
        const selected = selectedIds.has(row.dataset.bulkDeleteRow);
        row.classList.toggle('bulk-delete-row-selected', selected);
        row.setAttribute('aria-selected', String(selected));
        const rowCheckbox = row.querySelector('[data-bulk-delete-checkbox]');
        if (rowCheckbox) rowCheckbox.checked = selected;
      });
      if (button) button.disabled = selectedIds.size === 0;
      if (count) count.textContent = `(${selectedIds.size})`;
      if (allCheckbox) {
        allCheckbox.checked = checkboxes.length > 0 && selectedIds.size === checkboxes.length;
        allCheckbox.indeterminate = selectedIds.size > 0 && selectedIds.size < checkboxes.length;
        allCheckbox.disabled = checkboxes.length === 0;
      }
    };

    allCheckbox?.addEventListener('change', () => {
      checkboxes.forEach((checkbox) => { checkbox.checked = allCheckbox.checked; });
      updateSelection();
    });

    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));

    scope?.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-bulk-delete-trigger]');
      if (!trigger) return;
      const row = trigger.closest('[data-bulk-delete-row]');
      if (!row) return;
      const checkbox = row.querySelector('[data-bulk-delete-checkbox]');
      if (!checkbox) return;
      event.preventDefault();
      event.stopPropagation();
      checkbox.checked = !checkbox.checked;
      updateSelection();
    });

    scope?.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      const trigger = event.target.closest('[data-bulk-delete-trigger]');
      if (!trigger) return;
      const row = trigger.closest('[data-bulk-delete-row]');
      if (!row) return;
      const checkbox = row.querySelector('[data-bulk-delete-checkbox]');
      if (!checkbox) return;
      event.preventDefault();
      checkbox.checked = !checkbox.checked;
      updateSelection();
    });

    form.addEventListener('submit', (event) => {
      if (values) values.replaceChildren();
      const selectedIds = checkboxes
        .filter((checkbox) => checkbox.checked)
        .map((checkbox) => checkbox.value);
      if (selectedIds.length === 0) {
        event.preventDefault();
        return;
      }
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
        event.preventDefault();
        return;
      }
      const fieldName = form.dataset.bulkDeleteForm === 'users'
        ? 'user_ids[]'
        : form.dataset.bulkDeleteForm === 'customers'
          ? 'customer_ids[]'
          : 'part_ids[]';
      selectedIds.forEach((id) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = fieldName;
        input.value = id;
        values?.append(input);
      });
    });

    updateSelection();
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
  alert.className = `alert alert-${alertType} app-flash app-flash-${alertType} alert-dismissible fade show`;
  alert.setAttribute('role', 'alert');
  const icon = document.createElement('div');
  icon.className = 'app-flash-icon';
  icon.innerHTML = alertType === 'success'
    ? '<i class="bi bi-check-circle-fill" aria-hidden="true"></i>'
    : alertType === 'danger'
      ? '<i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>'
      : '<i class="bi bi-info-circle-fill" aria-hidden="true"></i>';
  const content = document.createElement('div');
  content.className = 'app-flash-content';
  const title = document.createElement('strong');
  title.textContent = alertType === 'success' ? 'Success' : alertType === 'danger' ? 'Action failed' : 'Notification';
  const text = document.createElement('span');
  text.textContent = String(message);
  content.append(title, text);
  alert.append(icon, content);
  const close = document.createElement('button');
  close.type = 'button';
  close.className = 'btn-close';
  close.setAttribute('data-bs-dismiss', 'alert');
  close.setAttribute('aria-label', 'Close');
  alert.append(close);
  container.prepend(alert);
  window.setTimeout(() => {
    alert.classList.remove('show');
    window.setTimeout(() => alert.remove(), 180);
  }, 4500);
};
