document.addEventListener('DOMContentLoaded', () => {
  const themePreferenceKey = 'ham-theme-preference';
  const themeRoot = document.documentElement;
  let fallbackTransitionTimer = 0;
  const mediaQueryMatches = (query) => window.matchMedia
    ? window.matchMedia(query).matches
    : false;
  const readThemePreference = () => {
    try {
      const preference = window.localStorage.getItem(themePreferenceKey);
      return ['light', 'dark', 'system'].includes(preference) ? preference : 'system';
    } catch (error) {
      console.error('Unable to read the saved theme preference.', error);
      return 'system';
    }
  };
  const updateThemeChoices = (preference) => {
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
      const selected = button.dataset.themeChoice === preference;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
  };
  updateThemeChoices(readThemePreference());
  window.addEventListener('storage', (event) => {
    if (event.key === themePreferenceKey) updateThemeChoices(readThemePreference());
  });

  const chooseTheme = (preference, button) => {
    if (!['light', 'dark', 'system'].includes(preference)) return;

    try {
      window.localStorage.setItem(themePreferenceKey, preference);
    } catch (error) {
      console.error('Unable to save the theme preference.', error);
    }

    const applyPreference = () => {
      const theme = preference === 'system'
        ? mediaQueryMatches('(prefers-color-scheme: dark)') ? 'dark' : 'light'
        : preference;
      themeRoot.dataset.theme = theme;
      themeRoot.dataset.bsTheme = theme;
      updateThemeChoices(preference);
      window.dispatchEvent(new CustomEvent('ham-theme-change', {
        detail: { preference, theme }
      }));
    };

    if (mediaQueryMatches('(prefers-reduced-motion: reduce)')) {
      applyPreference();
      return;
    }

    const bounds = button.getBoundingClientRect();
    const originX = bounds.left + bounds.width / 2;
    const originY = bounds.top + bounds.height / 2;
    const revealRadius = Math.hypot(
      Math.max(originX, window.innerWidth - originX),
      Math.max(originY, window.innerHeight - originY)
    );
    themeRoot.style.setProperty('--theme-reveal-x', `${originX}px`);
    themeRoot.style.setProperty('--theme-reveal-y', `${originY}px`);
    themeRoot.style.setProperty('--theme-reveal-radius', `${revealRadius}px`);

    const clearRevealOrigin = () => {
      themeRoot.style.removeProperty('--theme-reveal-x');
      themeRoot.style.removeProperty('--theme-reveal-y');
      themeRoot.style.removeProperty('--theme-reveal-radius');
    };

    if (typeof document.startViewTransition === 'function') {
      try {
        const transition = document.startViewTransition(applyPreference);
        transition.finished.then(clearRevealOrigin, clearRevealOrigin);
        return;
      } catch (error) {
        console.error('The theme view transition could not start; using the fallback.', error);
      }
    }

    window.clearTimeout(fallbackTransitionTimer);
    themeRoot.classList.add('theme-fallback-transition');
    applyPreference();
    fallbackTransitionTimer = window.setTimeout(() => {
      themeRoot.classList.remove('theme-fallback-transition');
      clearRevealOrigin();
    }, 340);
  };

  document.addEventListener('click', (event) => {
    const button = event.target instanceof Element
      ? event.target.closest('[data-theme-choice]')
      : null;
    if (button) chooseTheme(button.dataset.themeChoice, button);
  });

  const sidebarStyleKey = 'ham-sidebar-style';
  const applySidebarStyle = (style) => {
    const labeled = style === 'labeled';
    document.body.classList.toggle('sidebar-labeled', labeled);
    document.querySelectorAll('[data-sidebar-style-toggle]').forEach((button) => {
      const label = labeled ? 'Use icon sidebar' : 'Use labeled sidebar';
      button.setAttribute('aria-label', label);
      button.setAttribute('title', label);
      button.setAttribute('aria-pressed', String(labeled));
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
  document.addEventListener('click', (event) => {
    const button = event.target instanceof Element
      ? event.target.closest('[data-sidebar-toggle]')
      : null;
    if (!button) return;
    const sidebar = document.getElementById(button.dataset.sidebarToggle || 'sidebar');
    sidebar?.classList.toggle('sidebar-open');
  });

  const initializePageFeatures = () => {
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

  document.querySelectorAll('form[data-auto-filter-form]').forEach((form) => {
    let searchTimeout;
    const search = form.querySelector('input[name="q"]');

    form.addEventListener('change', (event) => {
      if (event.target instanceof HTMLSelectElement
        || event.target instanceof HTMLInputElement
          && (event.target.type === 'radio' || event.target.type === 'date')) {
        form.requestSubmit();
      }
    });

    search?.addEventListener('input', () => {
      window.clearTimeout(searchTimeout);
      searchTimeout = window.setTimeout(() => form.requestSubmit(), 450);
    });
  });

  document.querySelectorAll('[data-table-filter-form]').forEach((form) => {
    const tableSelector = form.dataset.tableFilterTarget;
    if (!tableSelector) return;
    const table = document.querySelector(tableSelector);
    if (!(table instanceof HTMLTableElement)) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-filter-row]'));
    const emptyRow = table.querySelector('[data-filter-empty]');
    const search = form.querySelector('[data-table-filter-search]');

    const applyFilters = () => {
      const query = search?.value.trim().toLowerCase() || '';
      const selectedFilters = new Map();
      form.querySelectorAll('[data-table-filter-key]').forEach((control) => {
        if (control instanceof HTMLInputElement && control.type === 'radio') {
          if (control.checked) selectedFilters.set(control.dataset.tableFilterKey, control.value);
          return;
        }
        selectedFilters.set(control.dataset.tableFilterKey, control.value);
      });

      let visibleRows = 0;
      rows.forEach((row) => {
        const matchesSearch = !query || (row.dataset.filterText || '').includes(query);
        const matchesFilters = Array.from(selectedFilters).every(([key, value]) => (
          !value || row.dataset[key] === value
        ));
        row.hidden = !matchesSearch || !matchesFilters;
        if (!row.hidden) visibleRows += 1;
      });

      if (emptyRow) emptyRow.hidden = visibleRows > 0;
    };

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      applyFilters();
    });
    form.addEventListener('input', applyFilters);
    form.addEventListener('change', applyFilters);
    form.addEventListener('reset', () => window.setTimeout(applyFilters, 0));
    applyFilters();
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
  };

  initializePageFeatures();
  window.addEventListener('ham:page-loaded', initializePageFeatures);
  window.dispatchEvent(new CustomEvent('ham:page-loaded'));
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

document.addEventListener('DOMContentLoaded', () => {
  const moduleStylePath = '/assets/css/modules/';
  const moduleScriptPath = '/assets/js/modules/';
  const loadedModuleScripts = new Set(
    Array.from(document.querySelectorAll('script[src]'))
      .map((script) => new URL(script.src, window.location.href).pathname)
      .filter((path) => path.includes(moduleScriptPath))
  );
  let activeNavigation = null;

  const getModuleStyles = (root) => Array.from(root.querySelectorAll('link[rel="stylesheet"][href]'))
    .filter((link) => new URL(link.href, window.location.href).pathname.includes(moduleStylePath));

  const loadModuleStyles = async (incomingDocument) => {
    const incomingStyles = getModuleStyles(incomingDocument);
    const currentStyles = getModuleStyles(document);
    const currentPaths = new Set(currentStyles.map((link) => new URL(link.href).pathname));
    const incomingPaths = new Set(incomingStyles.map((link) => new URL(link.href).pathname));
    const addedStyles = [];

    try {
      for (const style of incomingStyles) {
        const href = new URL(style.href, window.location.href);
        if (currentPaths.has(href.pathname)) continue;

        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href.href;
        const loaded = new Promise((resolve, reject) => {
          link.addEventListener('load', resolve, { once: true });
          link.addEventListener('error', () => reject(new Error(`Unable to load page stylesheet: ${href.pathname}`)), { once: true });
        });
        document.head.append(link);
        addedStyles.push(link);
        await loaded;
      }
    } catch (error) {
      addedStyles.forEach((link) => link.remove());
      throw error;
    }

    currentStyles.forEach((link) => {
      if (!incomingPaths.has(new URL(link.href).pathname)) link.remove();
    });
  };

  const loadModuleScripts = async (incomingDocument) => {
    const scripts = Array.from(incomingDocument.querySelectorAll('script[src]'))
      .filter((script) => new URL(script.src, window.location.href).pathname.includes(moduleScriptPath));

    for (const script of scripts) {
      const source = new URL(script.src, window.location.href);
      if (loadedModuleScripts.has(source.pathname)) continue;

      const pageScript = document.createElement('script');
      pageScript.src = source.href;
      pageScript.async = false;
      await new Promise((resolve, reject) => {
        pageScript.addEventListener('load', resolve, { once: true });
        pageScript.addEventListener('error', () => reject(new Error(`Unable to load page script: ${source.pathname}`)), { once: true });
        document.body.append(pageScript);
      });
      loadedModuleScripts.add(source.pathname);
    }
  };

  const updateActivePageLink = (url) => {
    const currentPage = url.searchParams.get('page') || 'dashboard';
    document.querySelectorAll('.side-nav a.nav-link[href], .sidebar-settings-link[href]').forEach((link) => {
      const linkUrl = new URL(link.href, window.location.href);
      const active = linkUrl.pathname === url.pathname
        && (linkUrl.searchParams.get('page') || 'dashboard') === currentPage;
      link.classList.toggle('active', active);
      if (active) {
        link.setAttribute('aria-current', 'page');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  };

  const navigateToPage = async (url, addHistory) => {
    activeNavigation?.abort();
    const controller = new AbortController();
    activeNavigation = controller;

    try {
      const response = await window.fetch(url.href, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller.signal
      });
      if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) {
        window.location.assign(response.url);
        return;
      }

      const html = await response.text();
      const incomingDocument = new DOMParser().parseFromString(html, 'text/html');
      const destinationUrl = new URL(response.url || url.href, window.location.href);
      const incomingMainColumn = incomingDocument.querySelector('.main-column');
      const currentMainColumn = document.querySelector('.main-column');
      if (!incomingMainColumn || !currentMainColumn) {
        window.location.assign(destinationUrl.href);
        return;
      }

      await loadModuleStyles(incomingDocument);
      if (controller.signal.aborted) return;
      window.dispatchEvent(new CustomEvent('ham:before-page-change'));
      currentMainColumn.innerHTML = incomingMainColumn.innerHTML;
      currentMainColumn.dataset.pageView = incomingMainColumn.dataset.pageView || 'error';
      currentMainColumn.toggleAttribute('data-pos-page', incomingMainColumn.hasAttribute('data-pos-page'));
      document.title = incomingDocument.title;

      const incomingToken = incomingDocument.querySelector('meta[name="csrf-token"]')?.content;
      const currentToken = document.querySelector('meta[name="csrf-token"]');
      if (incomingToken && currentToken) currentToken.content = incomingToken;

      if (addHistory) window.history.pushState({ hamPage: true }, '', destinationUrl.href);
      updateActivePageLink(destinationUrl);
      await loadModuleScripts(incomingDocument);
      if (controller.signal.aborted) return;
      window.dispatchEvent(new CustomEvent('ham:page-loaded'));
      window.scrollTo(0, 0);
      const sidebar = document.getElementById('appSidebar');
      if (sidebar) window.bootstrap?.Offcanvas?.getInstance(sidebar)?.hide();
    } catch (error) {
      if (error.name === 'AbortError') return;
      console.error('In-app navigation failed; loading the requested page normally.', error);
      window.location.assign(url.href);
    } finally {
      if (activeNavigation === controller) activeNavigation = null;
    }
  };

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!anchor || anchor.target && anchor.target !== '_self' || anchor.hasAttribute('download')) return;

    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin
      || url.pathname !== window.location.pathname
      || !url.pathname.endsWith('/index.php')
      || url.searchParams.has('report')) {
      return;
    }
    if (url.href === window.location.href) return;

    event.preventDefault();
    navigateToPage(url, true);
  });

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented) return;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.method.toLowerCase() === 'post') {
      const actionUrl = new URL(form.action || window.location.href, window.location.href);
      if (actionUrl.origin !== window.location.origin || !actionUrl.pathname.endsWith('/actions.php')) return;

      event.preventDefault();
      const submitButtons = Array.from(form.querySelectorAll('[type="submit"]'));
      submitButtons.forEach((button) => { button.disabled = true; });
      const executeAction = async () => {
        try {
          const response = await window.appFetch(actionUrl.href, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          });
          if (new URL(response.url).pathname.endsWith('/login.php')) {
            window.location.assign(response.url);
            return;
          }
          await response.text();
          const destination = new URL(response.url || actionUrl.href, window.location.href);
          await navigateToPage(destination, true);
        } catch (error) {
          console.error('The form action could not be submitted in-app.', error);
          form.submit();
        } finally {
          submitButtons.forEach((button) => { button.disabled = false; });
        }
      };
      executeAction();
      return;
    }

    if (!form.matches('form[data-auto-filter-form]')) return;

    const url = new URL(form.action || window.location.href, window.location.href);
    if (url.origin !== window.location.origin || !url.pathname.endsWith('/index.php')) return;

    const parameters = new URLSearchParams();
    new FormData(form).forEach((value, name) => {
      if (typeof value === 'string') parameters.append(name, value);
    });
    url.search = parameters.toString();
    event.preventDefault();
    if (url.href !== window.location.href) navigateToPage(url, true);
  });

  window.addEventListener('popstate', () => {
    navigateToPage(new URL(window.location.href), false);
  });
});
