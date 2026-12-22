const initializeInventoryPage = () => {
  if (document.querySelector('.main-column')?.dataset.pageView !== 'inventory') return;

  const movementType = document.querySelector('#movement-type');
  const movementCost = document.querySelector('#movement-unit-cost');
  movementType?.addEventListener('change', () => {
    if (movementCost) movementCost.required = movementType.value === 'IN';
  });

  const search = document.querySelector('[data-table-search]');
  if (!search) return;

  const card = search.closest('.card');
  const rows = Array.from(card?.querySelectorAll('[data-search-row]') || []);
  const body = card?.querySelector('tbody');
  const info = card?.querySelector('[data-page-info]');
  const previous = card?.querySelector('[data-page-prev]');
  const next = card?.querySelector('[data-page-next]');
  const noResults = card?.querySelector('[data-no-results]');
  const filterButtons = Array.from(card?.querySelectorAll('[data-stock-filter]') || []);
  const sortButtons = Array.from(card?.querySelectorAll('[data-inventory-sort]') || []);
  let page = 0;
  let activeFilter = 'all';
  let activeSort = 'name-asc';
  const pageSize = 25;

  const sortRows = (first, second) => {
    if (activeSort === 'stock-asc' || activeSort === 'stock-desc') {
      const difference = Number(first.dataset.stockQuantity) - Number(second.dataset.stockQuantity);
      return activeSort === 'stock-asc' ? difference : -difference;
    }

    const firstName = first.querySelector('td strong')?.textContent.trim() || '';
    const secondName = second.querySelector('td strong')?.textContent.trim() || '';
    const comparison = firstName.localeCompare(secondName);
    return activeSort === 'name-asc' ? comparison : -comparison;
  };

  const updateRows = () => {
    const query = search.value.toLowerCase().trim();
    const orderedRows = rows.slice().sort(sortRows);
    const matches = orderedRows.filter((row) => {
      const matchesFilter = activeFilter === 'all' || row.dataset.stockStatus === activeFilter;
      return matchesFilter && row.textContent.toLowerCase().includes(query);
    });
    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
    page = Math.min(page, pages - 1);

    orderedRows.forEach((row) => {
      if (body) body.append(row);
    });
    if (body && noResults) body.append(noResults);

    rows.forEach((row) => { row.hidden = true; });
    matches.slice(page * pageSize, (page + 1) * pageSize).forEach((row) => { row.hidden = false; });
    if (noResults) noResults.hidden = matches.length > 0;
    if (info) info.textContent = matches.length ? `Showing ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, matches.length)} of ${matches.length}` : 'No matching records';
    if (previous) previous.disabled = page === 0;
    if (next) next.disabled = page >= pages - 1;

    const counts = rows.reduce((result, row) => {
      result[row.dataset.stockStatus] = (result[row.dataset.stockStatus] || 0) + 1;
      return result;
    }, {});
    card?.querySelectorAll('[data-filter-count]').forEach((count) => {
      const filter = count.dataset.filterCount;
      count.textContent = filter === 'all' ? String(rows.length) : String(counts[filter] || 0);
    });
  };

  filterButtons.forEach((button) => {
    button.addEventListener('click', () => {
      activeFilter = button.dataset.stockFilter || 'all';
      page = 0;
      filterButtons.forEach((filterButton) => {
        const isActive = filterButton === button;
        filterButton.classList.toggle('active', isActive);
        filterButton.setAttribute('aria-pressed', String(isActive));
      });
      updateRows();
    });
  });

  sortButtons.forEach((button) => {
    button.addEventListener('click', () => {
      activeSort = button.dataset.inventorySort || 'name-asc';
      sortButtons.forEach((sortButton) => {
        const isActive = sortButton === button;
        sortButton.classList.toggle('active', isActive);
        sortButton.setAttribute('aria-pressed', String(isActive));
      });
      updateRows();
    });
  });

  search.addEventListener('input', () => { page = 0; updateRows(); });
  previous?.addEventListener('click', () => { page--; updateRows(); });
  next?.addEventListener('click', () => { page++; updateRows(); });
  updateRows();
};

window.addEventListener('ham:page-loaded', initializeInventoryPage);
