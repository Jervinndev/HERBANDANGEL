const initializeCustomersPage = () => {
    if (document.querySelector('.main-column')?.dataset.pageView !== 'customers') return;

    document.querySelectorAll('.customer-edit-button').forEach((button) => {
        button.addEventListener('click', () => {
            const dropdown = button.closest('.dropdown');
            if (dropdown) bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('[data-bs-toggle="dropdown"]')).hide();
            document.getElementById('editCustomerId').value = button.dataset.id || '';
            document.getElementById('editCustomerName').value = button.dataset.name || '';
            document.getElementById('editCustomerPhone').value = button.dataset.phone || '';
            document.getElementById('editCustomerEmail').value = button.dataset.email || '';
            document.getElementById('editCustomerAddress').value = button.dataset.address || '';
        });
    });

    document.querySelectorAll('.customer-details-button').forEach((button) => {
        button.addEventListener('click', () => {
            const dropdown = button.closest('.dropdown');
            if (dropdown) bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('[data-bs-toggle="dropdown"]')).hide();
            const name = button.dataset.name || '';
            const nameParts = name.trim().split(/\s+/).filter(Boolean);
            const initials = nameParts.length > 1
                ? nameParts[0].charAt(0) + nameParts[nameParts.length - 1].charAt(0)
                : (nameParts[0]?.charAt(0) || '?');
            document.getElementById('detailsCustomerAvatar').textContent = initials.toUpperCase();
            document.getElementById('detailsCustomerName').textContent = name;
            document.getElementById('detailsCustomerPhone').textContent = button.dataset.phone || 'Not provided';
            document.getElementById('detailsCustomerEmail').textContent = button.dataset.email || 'Not provided';
            document.getElementById('detailsCustomerAddress').textContent = button.dataset.address || 'Not provided';
            document.getElementById('detailsCustomerMotorcycles').textContent =
                `${button.dataset.motorcycles || '0'} linked motorcycle${button.dataset.motorcycles === '1' ? '' : 's'}`;
        });
    });

};

window.addEventListener('ham:page-loaded', initializeCustomersPage);
