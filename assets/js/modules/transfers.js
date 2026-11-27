document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('[data-transfer-items]');
  const template = document.querySelector('[data-transfer-template]');
  document.querySelector('[data-add-transfer-row]')?.addEventListener('click', () => {
    if (container && template) container.append(template.content.cloneNode(true));
  });

  container?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove-row]');
    button?.closest('.transfer-item-row')?.remove();
  });
});
