const initializeTransfersPage = () => {
  if (document.querySelector('.main-column')?.dataset.pageView !== 'transfers') return;

  const container = document.querySelector('[data-transfer-items]');
  const template = document.querySelector('[data-transfer-template]');
  document.querySelector('[data-add-transfer-row]')?.addEventListener('click', () => {
    if (container && template) container.append(template.content.cloneNode(true));
  });

  container?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove-row]');
    button?.closest('.transfer-item-row')?.remove();
  });

  container?.addEventListener('change', (event) => {
    const select = event.target.closest('[data-transfer-part-select]');
    if (!select) return;

    const option = select.options[select.selectedIndex];
    const preview = select.closest('.transfer-item-row')?.querySelector('[data-transfer-part-preview]');
    if (!preview) return;

    const image = option?.dataset.image || '';
    preview.replaceChildren();
    if (image) {
      const img = document.createElement('img');
      img.src = image;
      img.alt = '';
      preview.append(img);
    } else {
      const placeholder = document.createElement('span');
      placeholder.className = 'transfer-part-placeholder';
      placeholder.innerHTML = '<i class="bi bi-box-seam" aria-hidden="true"></i>';
      preview.append(placeholder);
    }
  });
};

window.addEventListener('ham:page-loaded', initializeTransfersPage);
