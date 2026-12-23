const initializeJobsPage = () => {
  if (document.querySelector('.main-column')?.dataset.pageView !== 'jobs') return;

  const container = document.querySelector('[data-job-parts]');
  const template = document.querySelector('[data-job-part-template]');
  document.querySelector('[data-add-job-part]')?.addEventListener('click', () => {
    if (container && template) container.append(template.content.cloneNode(true));
  });

  container?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove-row]');
    button?.closest('.job-part-row')?.remove();
  });
};

window.addEventListener('ham:page-loaded', initializeJobsPage);
