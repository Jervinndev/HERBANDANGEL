document.addEventListener('DOMContentLoaded', () => {
  const movementType = document.querySelector('#movement-type');
  const movementCost = document.querySelector('#movement-unit-cost');
  movementType?.addEventListener('change', () => {
    if (movementCost) movementCost.required = movementType.value === 'IN';
  });

  const search = document.querySelector('[data-table-search]');
  if (!search) return;

  const card = search.closest('.card');
  const rows = Array.from(card?.querySelectorAll('[data-search-row]') || []);
  const info = card?.querySelector('[data-page-info]');
  const previous = card?.querySelector('[data-page-prev]');
  const next = card?.querySelector('[data-page-next]');
  let page = 0;
  const pageSize = 25;
  const updateRows = () => {
    const query = search.value.toLowerCase();
    const matches = rows.filter((row) => row.textContent.toLowerCase().includes(query));
    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
    page = Math.min(page, pages - 1);
    rows.forEach((row) => { row.hidden = true; });
    matches.slice(page * pageSize, (page + 1) * pageSize).forEach((row) => { row.hidden = false; });
    if (info) info.textContent = matches.length ? `Showing ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, matches.length)} of ${matches.length}` : 'No matching records';
    if (previous) previous.disabled = page === 0;
    if (next) next.disabled = page >= pages - 1;
  };

  search.addEventListener('input', () => { page = 0; updateRows(); });
  previous?.addEventListener('click', () => { page--; updateRows(); });
  next?.addEventListener('click', () => { page++; updateRows(); });
  updateRows();
});
